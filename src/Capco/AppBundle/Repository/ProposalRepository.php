<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProposalStepInterface;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\Traits\ContributionRepositoryTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Log\LoggerInterface;

class ProposalRepository extends EntityRepository
{
    use ContributionRepositoryTrait;

    private LoggerInterface $logger;

    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    public function lockForAssessmentUpdate(Proposal $proposal): void
    {
        // Lock the parent even for the first draft and refresh any previously loaded assessment.
        $this->createQueryBuilder(alias: 'p')
            ->addSelect(select: 'assessment')
            ->leftJoin(join: 'p.assessment', alias: 'assessment')
            ->where(predicates: 'p.id = :id')
            ->setParameter(key: 'id', value: $proposal->getId())
            ->getQuery()
            ->setHint(name: Query::HINT_REFRESH, value: true)
            ->setLockMode(lockMode: LockMode::PESSIMISTIC_WRITE)
            ->getSingleResult()
        ;
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'p');
        $qb->addSelect(
            'progressSteps',
            'status',
            'author',
            'theme',
            'district',
            'category',
            'likers',
            'proposalEvaluation',
            'proposalForm',
            'step'
        )
            ->leftJoin(join: 'p.proposalForm', alias: 'proposalForm')
            ->leftJoin(join: 'proposalForm.step', alias: 'step')
            ->leftJoin(join: 'p.author', alias: 'author')
            ->leftJoin(join: 'p.status', alias: 'status')
            ->leftJoin(join: 'p.theme', alias: 'theme')
            ->leftJoin(join: 'p.district', alias: 'district')
            ->leftJoin(join: 'p.category', alias: 'category')
            ->leftJoin(join: 'p.likers', alias: 'likers')
            ->leftJoin(join: 'p.progressSteps', alias: 'progressSteps')
            ->leftJoin(join: 'p.proposalEvaluation', alias: 'proposalEvaluation')
            ->where(predicates: 'p.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @param array<int, list<int>> $referencesByForm
     *
     * @return list<Proposal>
     */
    public function findByFormAndReferences(array $referencesByForm): array
    {
        if ([] === $referencesByForm) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder(alias: 'proposal')
            ->addSelect('proposalForm', 'author')
            ->innerJoin(join: 'proposal.proposalForm', alias: 'proposalForm')
            ->leftJoin(join: 'proposal.author', alias: 'author')
        ;
        $conditions = $queryBuilder->expr()->orX();
        foreach ($referencesByForm as $formReference => $proposalReferences) {
            $conditions->add(arg: $queryBuilder->expr()->andX(
                "proposalForm.reference = :formReference{$formReference}",
                "proposal.reference IN (:proposalReferences{$formReference})"
            ));
            $queryBuilder
                ->setParameter(key: "formReference{$formReference}", value: $formReference)
                ->setParameter(key: "proposalReferences{$formReference}", value: array_values(array: array_unique(array: $proposalReferences)))
            ;
        }

        return $queryBuilder->andWhere($conditions)->getQuery()->getResult();
    }

    public static function getOneBySlugCacheKey(string $id)
    {
        return 'SiteImageRepository_getValuesIfEnabled_resultcache_' . $id;
    }

    /**
     * @throws NonUniqueResultException
     */
    public function getOneBySlug(string $slug): ?Proposal
    {
        // This subquery will use the "idx_slug" index to retrieve the proposal id
        $rsm = new ResultSetMapping();
        $rsm->addScalarResult(columnName: 'id', alias: 'id');

        $query = $this->_em
            ->createNativeQuery(sql: 'SELECT p.id as id FROM proposal p WHERE p.slug = :slug', rsm: $rsm)
            ->setParameter(key: 'slug', value: $slug)
        ;

        $id = $query->getSingleScalarResult();

        if (!$id) {
            return null;
        }

        // This query will hydrate the proposal
        $qb = $this->createQueryBuilder(alias: 'p')
            ->andWhere('p.id = :proposalId')
            ->setParameter(key: 'proposalId', value: $id)
        ;

        $filters = $this->_em->getFilters();
        $wasEnabled = $filters->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME);
        if ($wasEnabled) {
            $filters->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            $qb->andWhere('p.completionStatus = :completed OR p.draft = true')
                ->setParameter(key: 'completed', value: ContributionCompletionStatus::COMPLETED)
            ;
        }

        try {
            return $qb
                ->getQuery()
                ->useQueryCache(bool: true)
                ->enableResultCache(lifetime: 60, resultCacheId: self::getOneBySlugCacheKey(id: $slug))
                ->getOneOrNullResult()
            ;
        } finally {
            if ($wasEnabled) {
                $filters->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            }
        }
    }

    public function getProposalsGroupedByCollectSteps(User $user, bool $onlyVisible = false): array
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('district', 'status', 'theme', 'form', 'step')
            ->leftJoin(join: 'proposal.district', alias: 'district')
            ->leftJoin(join: 'proposal.status', alias: 'status')
            ->leftJoin(join: 'proposal.theme', alias: 'theme')
            ->leftJoin(join: 'proposal.proposalForm', alias: 'form')
            ->leftJoin(join: 'form.step', alias: 'step')
            ->andWhere('proposal.author = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        $results = $qb->getQuery()->getResult();

        if ($onlyVisible) {
            $results = array_filter(array: $results, callback: fn ($proposal) => $proposal->isVisible());
        }

        $proposalsWithStep = [];
        foreach ($results as $result) {
            $collectStep = $result->getProposalForm()->getStep();

            if (!$collectStep) {
                continue;
            }

            if (isset($proposalsWithStep[$collectStep->getId()])) {
                $proposalsWithStep[$collectStep->getId()]['proposals'][] = $result;
            } else {
                $proposalsWithStep[$collectStep->getId()] = [
                    'step' => $collectStep,
                    'proposals' => [$result],
                ];
            }
        }

        return $proposalsWithStep;
    }

    public function countProposalsByFormAndEvaluer(ProposalForm $form, User $user): int
    {
        return $this->qbProposalsByFormAndEvaluer(form: $form, user: $user)
            ->select(select: 'COUNT(proposal.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function isViewerAnEvaluer(Proposal $proposal, User $user): bool
    {
        return $this->createQueryBuilder(alias: 'proposal')
            ->select(select: 'COUNT(proposal.id)')
            ->leftJoin(join: 'proposal.evaluers', alias: 'group')
            ->leftJoin(join: 'group.userGroups', alias: 'userGroup')
            ->andWhere('proposal.id = :id')
            ->andWhere('userGroup.user = :user')
            ->setParameter(key: 'id', value: $proposal->getId())
            ->setParameter(key: 'user', value: $user)
            ->getQuery()
            ->getSingleScalarResult() > 0
        ;
    }

    public function isViewerAnEvaluerOfAProposalOnForm(ProposalForm $form, User $user): bool
    {
        return $this->createQueryBuilder(alias: 'proposal')
            ->select(select: 'COUNT(proposal.id)')
            ->leftJoin(join: 'proposal.evaluers', alias: 'group')
            ->leftJoin(join: 'group.userGroups', alias: 'userGroup')
            ->andWhere('proposal.proposalForm = :form')
            ->andWhere('userGroup.user = :user')
            ->setParameter(key: 'form', value: $form)
            ->setParameter(key: 'user', value: $user)
            ->getQuery()
            ->getSingleScalarResult() > 0
        ;
    }

    public function getUnpublishedByFormAndAuthor(ProposalForm $form, User $author): array
    {
        return $this->getUnpublishedByFormQueryBuilder(form: $form)
            ->andWhere('proposal.author = :author')
            ->setParameter(key: 'author', value: $author)
            ->getQuery()
            ->getResult()
        ;
    }

    public function getUnpublishedByFormAndEmailToken(ProposalForm $form, string $emailToken): ?Proposal
    {
        return $this->getUnpublishedByFormQueryBuilder(form: $form)
            ->andWhere('proposal.emailToken = :emailToken')
            ->setParameter(key: 'emailToken', value: $emailToken)
            ->orderBy(sort: 'proposal.createdAt', order: 'ASC')
            ->addOrderBy(sort: 'proposal.id', order: 'ASC')
            ->setMaxResults(maxResults: 1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /** @return array<int, Proposal> */
    public function getUnpublishedByFormAndParticipantToken(ProposalForm $form, string $participantToken): array
    {
        return $this->getUnpublishedByFormQueryBuilder(form: $form)
            ->innerJoin(join: 'proposal.participant', alias: 'participant')
            ->andWhere('participant.token = :participantToken')
            ->setParameter(key: 'participantToken', value: base64_decode(string: $participantToken) ?: $participantToken)
            ->getQuery()
            ->getResult()
        ;
    }

    public function getProposalsByFormAndEvaluer(
        ProposalForm $form,
        User $user,
        int $first,
        int $offset,
        string $field,
        string $direction = 'DESC'
    ): Paginator {
        $qb = $this->qbProposalsByFormAndEvaluer(form: $form, user: $user)
            ->setFirstResult(firstResult: $first)
            ->setMaxResults(maxResults: $offset)
        ;

        if ('PUBLISHED_AT' === $field) {
            $qb->addOrderBy(sort: 'proposal.publishedAt', order: $direction);
        }

        return new Paginator(query: $qb);
    }

    public function countProposalsByFormAndParticipant(ProposalForm $form, Participant $participant): int
    {
        return (int) $this->qbProposalsByFormAndParticipant(form: $form, participant: $participant)
            ->select(select: 'COUNT(proposal.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getProposalsByFormAndParticipant(
        ProposalForm $form,
        Participant $participant,
        int $first,
        int $offset,
        string $field,
        string $direction = 'DESC'
    ): Paginator {
        $qb = $this->qbProposalsByFormAndParticipant(form: $form, participant: $participant)
            ->setFirstResult(firstResult: $first)
            ->setMaxResults(maxResults: $offset)
        ;

        match ($field) {
            'PUBLISHED_AT' => $qb->addOrderBy(sort: 'proposal.publishedAt', order: $direction),
            'CREATED_AT' => $qb->addOrderBy(sort: 'proposal.createdAt', order: $direction),
            'COST' => $qb->addOrderBy(sort: 'proposal.estimation', order: $direction),
            default => $qb->addOrderBy(sort: 'proposal.publishedAt', order: 'DESC'),
        };

        return new Paginator(query: $qb);
    }

    public function countFusionsByProposalForm(ProposalForm $form): int
    {
        // TODO: Let's try count(*)
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'COUNT(proposal)')
            ->andWhere('proposal.proposalForm = :form')
            ->andWhere('SIZE(proposal.childConnections) > 0')
            ->setParameter(key: 'form', value: $form)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countByUser(User $user): int
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'COUNT(proposal.id)')
            ->andWhere('proposal.author = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getByUser(User $user, ?int $limit = null, ?int $offset = null): array
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->andWhere('proposal.author = :author')
            ->setMaxResults(maxResults: $limit)
            ->setFirstResult(firstResult: $offset)
            ->setParameter(key: 'author', value: $user)
        ;

        return $qb->getQuery()->execute();
    }

    public function countAllByAuthor(User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'p');
        $qb->select(select: 'count(DISTINCT p)')
            ->andWhere('p.author = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findAllByAuthor(User $user): array
    {
        $qb = $this->createQueryBuilder(alias: 'p');
        $qb->andWhere('p.author = :author')->setParameter(key: 'author', value: $user);

        return $qb->getQuery()->getResult();
    }

    public function getOne(string $slug)
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('author', 'amedia', 'theme', 'status', 'district', 'responses', 'questions')
            ->leftJoin(join: 'proposal.author', alias: 'author')
            ->leftJoin(join: 'author.media', alias: 'amedia')
            ->leftJoin(join: 'proposal.theme', alias: 'theme')
            ->leftJoin(join: 'proposal.status', alias: 'status')
            ->leftJoin(join: 'proposal.district', alias: 'district')
            ->leftJoin(join: 'proposal.responses', alias: 'responses')
            ->leftJoin(join: 'responses.question', alias: 'questions')
            ->andWhere('proposal.slug = :slug')
            ->setParameter(key: 'slug', value: $slug)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getLast(?int $limit = 1, ?int $offset = 0)
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('author', 'amedia', 'theme', 'status', 'district')
            ->leftJoin(join: 'proposal.author', alias: 'author')
            ->leftJoin(join: 'author.media', alias: 'amedia')
            ->leftJoin(join: 'proposal.theme', alias: 'theme')
            ->leftJoin(join: 'proposal.status', alias: 'status')
            ->leftJoin(join: 'proposal.district', alias: 'district')
            ->andWhere('proposal.trashedStatus IS NULL')
            ->addOrderBy(sort: 'proposal.createdAt', order: 'DESC')
            ->addGroupBy(groupBy: 'proposal.id')
        ;

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
            $qb->setFirstResult(firstResult: $offset);
        }

        return $qb->getQuery()->execute();
    }

    /**
     * Get last proposals.
     */
    public function getLastByStep(mixed $limit, mixed $offset, AbstractStep $step)
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect('author', 'amedia', 'theme', 'status', 'district')
            ->leftJoin(join: 'proposal.author', alias: 'author')
            ->leftJoin(join: 'author.media', alias: 'amedia')
            ->leftJoin(join: 'proposal.theme', alias: 'theme')
            ->leftJoin(join: 'proposal.status', alias: 'status')
            ->leftJoin(join: 'proposal.district', alias: 'district')
            ->leftJoin(join: 'proposal.proposalForm', alias: 'f')
            ->andWhere('f.step = :step')
            ->setParameter(key: 'step', value: $step)
            ->addOrderBy(sort: 'proposal.createdAt', order: 'DESC')
            ->addGroupBy(groupBy: 'proposal.id')
        ;

        $qb->setMaxResults(maxResults: $limit);
        $qb->setFirstResult(firstResult: $offset);

        return $qb->getQuery()->execute();
    }

    public function countByAuthorAndProject(User $author, Project $project): int
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'COUNT(DISTINCT proposal)')
            ->leftJoin(join: 'proposal.proposalForm', alias: 'form')
            ->andWhere('form.step IN (:steps)')
            ->setParameter(
                key: 'steps',
                value: array_filter(array: $project->getRealSteps(), callback: fn ($step) => $step->isCollectStep() || $step->isSelectionStep())
            )
            ->andWhere('proposal.author = :author')
            ->setParameter(key: 'author', value: $author)
        ;

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function countByAuthorAndStep(User $author, CollectStep $step): int
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'COUNT(DISTINCT proposal)')
            ->leftJoin(join: 'proposal.proposalForm', alias: 'f')
            ->andWhere('proposal.author = :author')
            ->andWhere('f.step =:step')
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'author', value: $author)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function getProposalMarkersForCollectStep(CollectStep $step): array
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect(select: 'author')
            ->leftJoin(join: 'proposal.proposalForm', alias: 'proposalForm')
            ->leftJoin(join: 'proposal.author', alias: 'author')
            ->andWhere('proposalForm.step = :step')
            ->setParameter(key: 'step', value: $step)
        ;
        $qb = $this->getWithFilledAddressQueryBuilder(queryBuilder: $qb);

        return $qb->getQuery()->getArrayResult();
    }

    public function getProposalMarkersForSelectionStep(SelectionStep $step): array
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->addSelect(select: 'author')
            ->leftJoin(join: 'proposal.selections', alias: 'selections')
            ->leftJoin(join: 'proposal.author', alias: 'author')
            ->andWhere('selections.selectionStep = :step')
            ->setParameter(key: 'step', value: $step)
        ;
        $qb = $this->getWithFilledAddressQueryBuilder(queryBuilder: $qb);

        return $qb->getQuery()->getArrayResult();
    }

    public function getProposalsWithCostsForStep(CollectStep $step, ?int $limit = null): array
    {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select('proposal.title as name', 'proposal.estimation as value')
            ->leftJoin(join: 'proposal.proposalForm', alias: 'proposalForm')
            ->andWhere('proposalForm.step = :step')
            ->setParameter(key: 'step', value: $step)
            ->orderBy(sort: 'proposal.estimation', order: 'DESC')
        ;

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getArrayResult();
    }

    public function getProposalsWithVotesCountForSelectionStep(
        SelectionStep $step,
        $limit = null,
        $themeId = null,
        $districtId = null,
        $categoryId = null
    ): array {
        $qb = $this->getIsEnabledQueryBuilder()
            ->select(select: 'proposal.title as name')
            ->addSelect(
                select: '(
                SELECT COUNT(pv.id) as pvCount
                FROM CapcoAppBundle:ProposalSelectionVote pv
                LEFT JOIN pv.proposal as pvp
                LEFT JOIN pv.selectionStep ss
                WHERE ss.id = :stepId
                AND pvp.id = proposal.id
            ) as value'
            )
            ->leftJoin(join: 'proposal.selections', alias: 'selections')
            ->leftJoin(join: 'selections.selectionStep', alias: 'selectionStep')
            ->andWhere('selectionStep.id = :stepId')
            ->setParameter(key: 'stepId', value: $step->getId())
        ;

        if ($themeId) {
            $qb->leftJoin(join: 'proposal.theme', alias: 't')
                ->andWhere('t.id = :themeId')
                ->setParameter(key: 'themeId', value: $themeId)
            ;
        }

        if ($districtId) {
            $qb->leftJoin(join: 'proposal.district', alias: 'd')
                ->andWhere('d.id = :districtId')
                ->setParameter(key: 'districtId', value: $districtId)
            ;
        }

        if ($categoryId) {
            $qb->andWhere('proposal.category = :categoryId')->setParameter(
                key: 'categoryId',
                value: $categoryId
            );
        }

        $qb->orderBy(sort: 'value', order: 'DESC');

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getArrayResult();
    }

    public function getTotalCostForStep(CollectStep $step): int
    {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'p')
            ->select(select: 'SUM(p.estimation)')
            ->leftJoin(join: 'p.proposalForm', alias: 'pf')
            ->andWhere('pf.step = :step')
            ->setParameter(key: 'step', value: $step)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countForSelectionStep(
        SelectionStep $step,
        $themeId = null,
        $districtId = null,
        $categoryId = null
    ): int {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'p')
            ->select(select: 'COUNT(p.id)')
            ->leftJoin(join: 'p.selections', alias: 'selections')
            ->leftJoin(join: 'selections.selectionStep', alias: 'ss')
            ->andWhere('ss.id = :stepId')
            ->setParameter(key: 'stepId', value: $step->getId())
        ;

        if ($themeId) {
            $qb->leftJoin(join: 'p.theme', alias: 't')
                ->andWhere('t.id = :themeId')
                ->setParameter(key: 'themeId', value: $themeId)
            ;
        }

        if ($districtId) {
            $qb->leftJoin(join: 'p.district', alias: 'd')
                ->andWhere('d.id = :districtId')
                ->setParameter(key: 'districtId', value: $districtId)
            ;
        }

        if ($categoryId) {
            $qb->leftJoin(join: 'p.category', alias: 'category')
                ->andWhere('category.id = :categoryId')
                ->setParameter(key: 'categoryId', value: $categoryId)
            ;
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function getWithFilledAddressQueryBuilder(
        QueryBuilder $queryBuilder,
        string $alias = 'proposal'
    ): QueryBuilder {
        return $queryBuilder->andWhere($alias . '.address IS NOT NULL');
    }

    public function findFollowingProposalByUser(
        User $user,
        int $first = 0,
        int $offset = 100
    ): Paginator {
        $query = $this->createQueryBuilder(alias: 'p')
            ->leftJoin(join: 'p.followers', alias: 'f')
            ->andWhere('f.user = :user')
            ->andWhere('p.deletedAt IS NULL')
            ->setParameter(key: 'user', value: $user)
            ->setMaxResults(maxResults: $offset)
            ->setFirstResult(firstResult: $first)
        ;

        return new Paginator(query: $query);
    }

    public function countFollowingProposalByUser(User $user): int
    {
        $query = $this->createQueryBuilder(alias: 'p');
        $query
            ->select(select: 'COUNT(p.id)')
            ->leftJoin(join: 'p.followers', alias: 'f')
            ->andWhere('f.user = :user')
            ->andWhere('p.deletedAt IS NULL')
            ->setParameter(key: 'user', value: $user)
        ;

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countProposalVotesCreatedBetween(
        \DateTime $from,
        \DateTime $to,
        string $proposalId
    ): array {
        // Only accounted votes are counted: votes of a participant who has not reached the
        // step's minimum number of votes are not displayed.
        $qb = $this->createQueryBuilder(alias: 'proposal');
        $qb->select(select: 'proposal.id')
            ->addSelect(select: 'COUNT(DISTINCT selectionVotes.id) as sVotes, COUNT(DISTINCT collectVotes.id) as cVotes')
            ->leftJoin(
                join: 'proposal.collectVotes',
                alias: 'collectVotes',
                conditionType: 'WITH',
                condition: 'collectVotes.isAccounted = true AND collectVotes.createdAt BETWEEN :from AND :to'
            )
            ->leftJoin(
                join: 'proposal.selectionVotes',
                alias: 'selectionVotes',
                conditionType: 'WITH',
                condition: 'selectionVotes.isAccounted = true AND selectionVotes.createdAt BETWEEN :from AND :to'
            )
            ->andWhere($qb->expr()->eq(x: 'proposal.id', y: ':id'))
            ->groupBy(groupBy: 'proposal.id')
            ->setParameters(parameters: ['from' => $from, 'to' => $to, 'id' => $proposalId])
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function countProposalCommentsCreatedBetween(
        \DateTime $from,
        \DateTime $to,
        string $proposalId
    ): array {
        $qb = $this->createQueryBuilder(alias: 'proposal');
        $qb->select(select: 'proposal.id');
        $qb->addSelect(select: 'COUNT(comments.id) as countComment')
            ->leftJoin(join: 'proposal.comments', alias: 'comments')
            ->andWhere($qb->expr()->between(val: 'comments.createdAt', x: ':from', y: ':to'))
            ->andWhere($qb->expr()->eq(x: 'proposal.id', y: ':id'))
            ->setParameters(parameters: ['from' => $from, 'to' => $to, 'id' => $proposalId])
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function proposalStepChangedBetween(
        \DateTime $from,
        \DateTime $to,
        string $proposalId
    ): array {
        $qb = $this->createQueryBuilder(alias: 'proposal');
        // Steps created in the new back office only have a label: fall back to it, like AbstractStep::getTitle().
        $qb->select(select: 'proposal.id')
            ->addSelect(
                "COALESCE(NULLIF(sStep.title, ''), sStep.label) as titleStep",
                'selections.createdAt',
                'status.name as sName',
                'status.color as sColor'
            )
            ->leftJoin(join: 'proposal.selections', alias: 'selections')
            ->leftJoin(join: 'selections.selectionStep', alias: 'sStep')
            ->leftJoin(join: 'selections.status', alias: 'status')
            ->andWhere($qb->expr()->between(val: 'selections.createdAt', x: ':from', y: ':to'))
            ->andWhere($qb->expr()->eq(x: 'proposal.id', y: ':id'))
            ->orderBy(sort: 'selections.createdAt', order: 'DESC')
            ->setParameters(parameters: ['from' => $from, 'to' => $to, 'id' => $proposalId])
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function countPublishedProposalByStep(CollectStep $cs): int
    {
        $query = $this->getProposalQueryPublishedByStep(cs: $cs);

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function countPublishedProposalByStepGroupedByStep(CollectStep $collectStep): int
    {
        $query = $this->getProposalQueryPublishedByStep(cs: $collectStep);
        $query->groupBy(groupBy: 'pf.step');

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    public function getProposalsByAuthorViewerCanSee(
        User $viewer,
        User $user,
        ?int $limit = null,
        ?int $offset = null
    ): array {
        $qb = $this->createProposalsByAuthorViewerCanSeeQuery(viewer: $viewer, user: $user)
            ->setMaxResults(maxResults: $limit)
            ->setFirstResult(firstResult: $offset)
        ;

        return $qb->getQuery()->getResult();
    }

    public function countProposalsByAuthorViewerCanSee(User $viewer, User $user): int
    {
        $qb = $this->createProposalsByAuthorViewerCanSeeQuery(viewer: $viewer, user: $user);
        $qb->select(select: 'COUNT(DISTINCT p.id)');

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function getPublicProposalsByAuthor(
        User $author,
        ?int $limit = null,
        ?int $offset = null
    ): array {
        $qb = $this->createPublicProposalsByAuthorQuery(author: $author);
        $qb->setMaxResults(maxResults: $limit)->setFirstResult(firstResult: $offset);

        return $qb->getQuery()->getResult();
    }

    public function countPublicProposalsByAuthor(User $author): int
    {
        $qb = $this->createPublicProposalsByAuthorQuery(author: $author);
        $qb->select(select: 'COUNT(DISTINCT p.id)');

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findByProposalIds(array $proposalIds = []): array
    {
        return $this->createQueryBuilder(alias: 'p')
            ->andWhere('p.id IN (:proposals)')
            ->setParameter(key: 'proposals', value: $proposalIds)
            ->getQuery()
            ->getResult()
        ;
    }

    public function getAssignedProposalsByProject(
        Project $project,
        User $viewer,
        int $first = 0,
        int $limit = 10
    ): Paginator {
        $qb = $this->getQueryProposalWithProject()
            ->distinct()
            ->leftJoin(join: 'p.proposalAnalysts', alias: 'analysts')
            ->leftJoin(join: 'p.decisionMaker', alias: 'decisionMaker')
            ->leftJoin(join: 'p.supervisor', alias: 'supervisor')
            ->andWhere('pas.project = :project')
        ;
        $qb->andWhere(
            $qb
                ->expr()
                ->orX(
                    'analysts.analyst = :viewer',
                    'decisionMaker.decisionMaker = :viewer',
                    'supervisor.supervisor = :viewer'
                )
        )
            ->setParameter(key: 'project', value: $project)
            ->setParameter(key: 'viewer', value: $viewer)
            ->setFirstResult(firstResult: $first)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }

    public function countAssignedProposalsByProject(Project $project, User $viewer): int
    {
        /** @var QueryBuilder $qb */
        $qb = $this->getQueryProposalWithProject()
            ->select(select: 'COUNT(DISTINCT(p.id))')
            ->leftJoin(join: 'p.proposalAnalysts', alias: 'analysts')
            ->leftJoin(join: 'p.decisionMaker', alias: 'decisionMaker')
            ->leftJoin(join: 'p.supervisor', alias: 'supervisor')
            ->andWhere('pas.project = :project')
        ;
        $qb->andWhere(
            $qb
                ->expr()
                ->orX(
                    'analysts.analyst = :viewer',
                    'decisionMaker.decisionMaker = :viewer',
                    'supervisor.supervisor = :viewer'
                )
        )
            ->setParameter(key: 'project', value: $project)
            ->setParameter(key: 'viewer', value: $viewer)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function findByProposalForm(ProposalForm $form): array
    {
        return $this->createQueryBuilder(alias: 'proposal')
            ->select(select: 'proposal.id')
            ->andWhere('proposal.proposalForm = :form')
            ->setParameter(key: 'form', value: $form)
            ->getQuery()
            ->getArrayResult()
        ;
    }

    public function getProposalByEmailAndTitleOnProposalForm(
        string $title,
        string $authorEmail,
        ProposalForm $proposalForm
    ): int {
        $query = $this->createQueryBuilder(alias: 'proposal')
            ->select(select: 'COUNT(proposal.id)')
            ->leftJoin(join: 'proposal.author', alias: 'author')
            ->andWhere('proposal.proposalForm = :form')
            ->andWhere('proposal.title = :title')
            ->andWhere('author.email = :user')
            ->andWhere('proposal.deletedAt IS NULL')
            ->andWhere('proposal.trashedAt IS NULL')
            ->setParameter(key: 'form', value: $proposalForm)
            ->setParameter(key: 'title', value: $title)
            ->setParameter(key: 'user', value: $authorEmail)
        ;

        return $query->getQuery()->getSingleScalarResult();
    }

    public function getProposalsByProject(string $projectId, ?int $limit = null, ?int $offset = null): array
    {
        $qb = $this->getQueryProposalWithProject();
        $qb->andWhere($qb->expr()->eq(x: 'pas.project', y: ':projectId'))->setParameter(
            key: ':projectId',
            value: $projectId
        );
        $qb->setMaxResults(maxResults: $limit);
        $qb->setFirstResult(firstResult: $offset);

        return $qb->getQuery()->getResult();
    }

    public function findArchivableByStep(AbstractStep $step, int $voteThreshold): array
    {
        if (false === $step instanceof CollectStep && false === $step instanceof SelectionStep) {
            throw new \Exception(message: 'Given step should be either Collect or Selection Step');
        }

        $isCollectStep = $step instanceof CollectStep;
        $votesTable = $isCollectStep ? 'collectVotes' : 'selectionVotes';

        $qb = $this
            ->createQueryBuilder(alias: 'p')
            ->addSelect(select: 'paperVotes')
        ;

        if ($isCollectStep) {
            $qb->join(join: 'p.proposalForm', alias: 'pf')
                ->join(join: 'pf.step', alias: 's')
            ;
        } else {
            $qb->join(join: 'p.selections', alias: 'selections')
                ->join(join: 'selections.selectionStep', alias: 's')
            ;
        }

        $qb->leftJoin(join: "p.{$votesTable}", alias: 'v', conditionType: 'p.proposal = v.proposal')
            ->leftJoin(join: 'p.paperVotes', alias: 'paperVotes', conditionType: 'p.proposal = paperVotes.proposal')
            ->where(predicates: 's.id = :step')
            ->andWhere('p.isArchived = false')
            ->groupBy(groupBy: 'p.id')
            ->having(having: '(COUNT(v.id) + COALESCE(paperVotes.totalCount, 0)) < :voteThreshold')
            ->setParameter(key: 'step', value: $step->getId())
            ->setParameter(key: 'voteThreshold', value: $voteThreshold)
        ;

        return $qb->getQuery()->getResult();
    }

    public function save(Proposal $proposal): bool
    {
        $this->_em->persist(entity: $proposal);
        $this->_em->flush();

        return true;
    }

    public function countPaperVotes(string $proposalId, string $stepId): int
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->select(select: 'pv.totalCount')
            ->join(join: 'p.paperVotes', alias: 'pv')
            ->where(predicates: 'p.id = :proposalId')
            ->andWhere('pv.step = :stepId')
            ->setParameter(key: 'proposalId', value: $proposalId)
            ->setParameter(key: 'stepId', value: $stepId)
        ;

        try {
            return $qb->getQuery()->getSingleScalarResult();
        } catch (NoResultException) {
            return 0;
        }
    }

    public function countPaperVotesPoints(string $proposalId, string $stepId): int
    {
        $qb = $this->createQueryBuilder(alias: 'p')
            ->select(select: 'pv.totalPointsCount')
            ->join(join: 'p.paperVotes', alias: 'pv')
            ->where(predicates: 'p.id = :proposalId')
            ->andWhere('pv.step = :stepId')
            ->setParameter(key: 'proposalId', value: $proposalId)
            ->setParameter(key: 'stepId', value: $stepId)
        ;

        try {
            return $qb->getQuery()->getSingleScalarResult();
        } catch (NoResultException) {
            return 0;
        }
    }

    public function getProposalCountByStepAndContributor(CollectStep $step, ContributorInterface $contributor): int
    {
        $qb = $this->createQueryBuilder(alias: 'proposal')
            ->select(select: 'COUNT(proposal.id)')
            ->leftJoin(join: 'proposal.proposalForm', alias: 'proposalForm')
            ->leftJoin(join: 'proposalForm.step', alias: 'step')
            ->andWhere('proposalForm.step = :step')
            ->setParameter(key: 'step', value: $step)
        ;

        if ($contributor instanceof Participant) {
            $qb->andWhere('proposal.participant = :participant')
                ->setParameter(key: 'participant', value: $contributor)
            ;
        } else {
            $qb->andWhere('proposal.author = :author')
                ->setParameter(key: 'author', value: $contributor)
            ;
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @param Proposal[] $proposals
     */
    public function hasNewContributionsForCollectOrSelectionStep(AbstractStep $step, array $proposals, \DateTimeImmutable $mostRecentFileModificationDate): bool
    {
        $proposalsIds = [];

        foreach ($proposals as $key => $proposal) {
            $proposalsIds[$key] = $proposal->getId();
        }

        return $this->hasNewProposal(step: $step, proposalsIds: $proposalsIds, mostRecentFileModificationDate: $mostRecentFileModificationDate)
            || $this->hasNewProposalNews(step: $step, proposalsIds: $proposalsIds, mostRecentFileModificationDate: $mostRecentFileModificationDate)
            || $this->hasNewProposalComment(step: $step, proposalsIds: $proposalsIds, mostRecentFileModificationDate: $mostRecentFileModificationDate);
    }

    /**
     * @return iterable<Proposal>
     */
    public function getProposalsByProposalStep(ProposalStepInterface $step): iterable
    {
        $qb = $this->getProposalByProposalStepQueryBuilder(step: $step);

        return $qb
            ->getQuery()
            ->toIterable()
        ;
    }

    public function countProposalsByProposalStep(ProposalStepInterface $step): int
    {
        $qb = $this->getProposalByProposalStepQueryBuilder(step: $step);
        $qb->select(select: 'COUNT(p)');

        return (int) $qb
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @return array<Proposal>
     */
    public function getAdminPaginated(?string $search = null, ?int $offset = null, ?int $limit = null): array
    {
        $qb = $this->getAdminPaginatedQueryBuilder(search: $search)
            ->orderBy(sort: 'p.createdAt', order: 'DESC')
            ->addOrderBy(sort: 'p.id', order: 'ASC')
        ;

        if (null !== $offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if (null !== $limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->getResult();
    }

    public function countAdminPaginated(?string $search = null): int
    {
        return (int) $this->getAdminPaginatedQueryBuilder(search: $search)
            ->select(select: 'COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getPublicTrashQueryBuilder(Project $project, bool $includePrivate = false): QueryBuilder
    {
        $query = $this->createQueryBuilder(alias: 'p')
            ->leftJoin(join: 'p.author', alias: 'trashAuthor')
            ->leftJoin(join: 'p.participant', alias: 'trashParticipant')
            ->innerJoin(join: 'p.proposalForm', alias: 'form')
            ->innerJoin(join: 'form.step', alias: 'collectStep')
            ->innerJoin(join: 'collectStep.projectAbstractStep', alias: 'projectStep')
            ->andWhere('projectStep.project = :project')
            ->andWhere('p.trashedStatus IS NOT NULL')
            ->andWhere('(p.published = true OR (p.requiresPriorModeration = true AND p.moderatedAt IS NOT NULL))')
            ->andWhere('(p.requiresPriorModeration = false OR (trashAuthor.confirmationToken IS NULL AND trashParticipant.confirmationToken IS NULL))')
            ->andWhere('p.draft = false')
            ->andWhere('p.deletedAt IS NULL')
            ->andWhere('p.isArchived = false')
            ->andWhere('p.completionStatus <> :missingRequirements')
            ->setParameter(key: 'project', value: $project)
            ->setParameter(key: 'missingRequirements', value: ContributionCompletionStatus::MISSING_REQUIREMENTS)
        ;
        if (!$includePrivate) {
            $query->andWhere('((collectStep.private = false AND collectStep.isEnabled = true) OR (p.published = true AND EXISTS (SELECT 1 FROM CapcoAppBundle:Selection selection JOIN selection.selectionStep selectionStep JOIN selectionStep.projectAbstractStep selectionProjectStep WHERE selection.proposal = p AND selectionStep.isEnabled = true AND selectionProjectStep.project = :project)))');
        }

        return $query;
    }

    /** @param list<Proposal> $proposals */
    public function prefetchTrashSelections(array $proposals): void
    {
        if (!$proposals) {
            return;
        }

        $this->createQueryBuilder(alias: 'p')
            ->select('p', 'selection')
            ->leftJoin(join: 'p.selections', alias: 'selection')
            ->where(predicates: 'p IN (:proposals)')
            ->setParameter(key: 'proposals', value: $proposals)
            ->getQuery()
            ->getResult()
        ;
    }

    protected function getIsEnabledQueryBuilder(string $alias = 'proposal'): QueryBuilder
    {
        return $this->createQueryBuilder(alias: $alias)
            ->andWhere($alias . '.draft = false')
            ->andWhere($alias . '.trashedAt IS NULL')
            ->andWhere($alias . '.deletedAt IS NULL')
            ->andWhere($alias . '.published = true')
        ;
    }

    protected function getQueryProposalWithProject(): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'p')
            ->leftJoin(join: 'p.proposalForm', alias: 'pf')
            ->leftJoin(join: 'pf.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pas')
        ;
    }

    private function getUnpublishedByFormQueryBuilder(ProposalForm $form): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'proposal')
            ->andWhere('proposal.proposalForm = :form')
            ->andWhere('proposal.published = false')
            ->andWhere('proposal.draft = false')
            ->andWhere('proposal.trashedStatus IS NULL')
            ->andWhere('proposal.deletedAt IS NULL')
            ->andWhere('proposal.isArchived = false')
            ->setParameter(key: 'form', value: $form)
            ->orderBy(sort: 'proposal.id', order: 'ASC')
        ;
    }

    private function getProposalByProposalStepQueryBuilder(ProposalStepInterface $step): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'p');

        if ($step instanceof SelectionStep) {
            $qb->innerJoin(join: 'CapcoAppBundle:Selection', alias: 's', conditionType: 'WITH', condition: 's.proposal = p.id')
                ->where(predicates: 's.selectionStep = :step')
            ;
        } elseif ($step instanceof CollectStep) {
            $qb->innerJoin(join: 'p.proposalForm', alias: 'pf')
                ->where(predicates: 'pf.step = :step')
                ->orderBy(sort: 'p.reference', order: 'ASC')
                ->addOrderBy(sort: 'p.id', order: 'ASC')
            ;
        }

        $qb->setParameter(key: 'step', value: $step);

        return $qb;
    }

    private function getAdminPaginatedQueryBuilder(?string $search = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'p');

        if (null !== $search && '' !== trim(string: $search)) {
            // Search in the title, the author (user or participant)
            // and the full reference displayed in the list ("<proposal form reference>-<proposal reference>").
            // These ManyToOne joins do not duplicate rows, so pagination and count stay accurate.
            $qb
                ->leftJoin(join: 'p.author', alias: 'author')
                ->leftJoin(join: 'p.participant', alias: 'participant')
                ->leftJoin(join: 'p.proposalForm', alias: 'proposalForm')
                ->andWhere(
                    $qb->expr()->orX(
                        'p.title LIKE :search',
                        'author.username LIKE :search',
                        'author.email LIKE :search',
                        'participant.username LIKE :search',
                        'participant.email LIKE :search',
                        "CONCAT(proposalForm.reference, '-', p.reference) LIKE :search"
                    )
                )
                ->setParameter(key: 'search', value: '%' . trim(string: $search) . '%')
            ;
        }

        return $qb;
    }

    // This return the query used to retrieve all the proposals of an author the logged user can see.
    private function createProposalsByAuthorViewerCanSeeQuery(
        User $viewer,
        User $user
    ): QueryBuilder {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'p');
        $qb->andWhere('p.author = :user')
            ->leftJoin(join: 'p.selections', alias: 'ps')
            ->leftJoin(join: 'p.proposalForm', alias: 'pf')
            ->leftJoin(join: 'pf.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pabs')
            ->leftJoin(join: 'pabs.project', alias: 'pro')
            ->leftJoin(join: 'pro.authors', alias: 'pr_au')
            ->leftJoin(join: 'pro.restrictedViewerGroups', alias: 'prvg')
            ->orderBy(sort: 'p.createdAt', order: 'DESC')
        ;
        if ($viewer !== $user && !$viewer->isSuperAdmin()) {
            // The call of the function below filters the contributions according to the visibility
            // of the project containing it, as well as the privileges of the connected user.
            $this->getContributionsViewerCanSee(qb: $qb, viewer: $viewer);
            if (!$viewer->isAdmin()) {
                $qb->andWhere(
                    $qb
                        ->expr()
                        ->orX(
                            $qb
                                ->expr()
                                ->andX(
                                    $qb->expr()->isInstanceOf(x: 's', y: ':collectStep'),
                                    $qb->expr()->eq(x: 's.private', y: 'false')
                                ),
                            $qb
                                ->expr()
                                ->andX(
                                    $qb->expr()->isInstanceOf(x: 's', y: ':collectStep'),
                                    $qb->expr()->eq(x: 's.private', y: 'true'),
                                    $qb->expr()->isNotNull(x: 'ps.selectionStep')
                                ),
                            $qb->expr()->eq(x: ':viewer', y: 'pr_au.user')
                        )
                );
                // All the proposals have a CollectStep.
                $qb->setParameter(key: ':collectStep', value: $this->_em->getClassMetadata(className: CollectStep::class));
            }
            $qb->setParameter(key: ':viewer', value: $viewer);
        }
        $qb->setParameter(key: ':user', value: $user);

        return $qb;
    }

    private function createPublicProposalsByAuthorQuery(User $author): QueryBuilder
    {
        $qb = $this->getIsEnabledQueryBuilder(alias: 'p');
        $qb->andWhere('p.author = :author')
            ->leftJoin(join: 'p.selections', alias: 'ps')
            ->leftJoin(join: 'p.proposalForm', alias: 'pf')
            ->leftJoin(join: 'pf.step', alias: 's')
            ->leftJoin(join: 's.projectAbstractStep', alias: 'pabs')
            ->leftJoin(join: 'pabs.project', alias: 'pro')
            ->orderBy(sort: 'p.createdAt', order: 'DESC')
            ->andWhere($qb->expr()->eq(x: 'pro.visibility', y: ProjectVisibilityMode::VISIBILITY_PUBLIC))
            ->andWhere(
                $qb
                    ->expr()
                    ->orX(
                        $qb
                            ->expr()
                            ->andX(
                                $qb->expr()->isInstanceOf(x: 's', y: ':collectStep'),
                                $qb->expr()->eq(x: 's.private', y: 'false')
                            ),
                        $qb
                            ->expr()
                            ->andX(
                                $qb->expr()->isInstanceOf(x: 's', y: ':collectStep'),
                                $qb->expr()->eq(x: 's.private', y: 'true'),
                                $qb->expr()->isNotNull(x: 'ps.selectionStep')
                            )
                    )
            )
            ->setParameters(parameters: [
                ':author' => $author,
                ':collectStep' => $this->_em->getClassMetadata(className: CollectStep::class),
            ])
        ;

        return $qb;
    }

    private function getProposalQueryPublishedByStep(CollectStep $cs): QueryBuilder
    {
        $query = $this->createQueryBuilder(alias: 'p');

        return $query
            ->select(select: 'count(p.id)')
            ->leftJoin(join: 'p.proposalForm', alias: 'pf')
            ->andWhere('pf.step = :cs')
            ->andWhere('p.draft = 0')
            ->andWhere('p.trashedAt IS NULL')
            ->andWhere('p.deletedAt IS NULL')
            ->andWhere('p.published = 1')
            ->setParameter(key: 'cs', value: $cs)
        ;
    }

    private function qbProposalsByFormAndEvaluer(ProposalForm $form, User $user): QueryBuilder
    {
        $query = $this->createQueryBuilder(alias: 'proposal')
            ->leftJoin(join: 'proposal.evaluers', alias: 'group')
            ->leftJoin(join: 'group.userGroups', alias: 'userGroup')
            ->andWhere('proposal.proposalForm = :form')
            ->andWhere('userGroup.user = :user')
            ->setParameter(key: 'form', value: $form)
            ->setParameter(key: 'user', value: $user)
        ;

        if (!$user->isAdmin()) {
            $query->andWhere('(proposal.requiresPriorModeration = false OR proposal.published = true OR proposal.draft = true OR proposal.trashedStatus IS NOT NULL OR proposal.isArchived = true OR proposal.author = :user)');
        }

        return $query;
    }

    private function qbProposalsByFormAndParticipant(ProposalForm $form, Participant $participant): QueryBuilder
    {
        return $this->getIsEnabledQueryBuilder()
            ->andWhere('proposal.proposalForm = :form')
            ->andWhere('proposal.participant = :participant')
            ->setParameter(key: 'form', value: $form)
            ->setParameter(key: 'participant', value: $participant)
        ;
    }

    /**
     * @param array<int, string> $proposalsIds
     */
    private function hasNewProposal(AbstractStep $step, array $proposalsIds, \DateTimeImmutable $mostRecentFileModificationDate): bool
    {
        $queryBuilder = $this->createQueryBuilder(alias: 'proposal');
        $queryBuilder
            ->select(select: 'COUNT(proposal.id)')
            ->where(predicates: 'proposal.id IN (:proposalsIds)')
            ->andWhere(
                $queryBuilder->expr()->orX(
                    'proposal.updatedAt >= :lastCheck',
                    'proposal.createdAt >= :lastCheck',
                    'proposal.publishedAt >= :lastCheck',
                    'proposal.trashedAt >= :lastCheck',
                    'proposal.undraftAt >= :lastCheck'
                )
            )
            ->setParameter(key: 'proposalsIds', value: $proposalsIds)
            ->setParameter(key: 'lastCheck', value: $mostRecentFileModificationDate, type: Types::DATETIME_IMMUTABLE)
        ;

        $hasNewProposal = $queryBuilder->getQuery()->getSingleScalarResult() > 0;
        $this->logger->info(
            message: sprintf(
                'Export command: capco:export:collect-selection:contributions, checking for new proposals since the last export generation %s',
                $mostRecentFileModificationDate->format(format: 'd-m-Y H:i:s')
            ),
            context: [
                'hasNewProposal' => $hasNewProposal,
                'stepSlug' => $step->getSlug(),
            ]
        );

        return $hasNewProposal;
    }

    /**
     * @param array<int, string> $proposalsIds
     */
    private function hasNewProposalNews(AbstractStep $step, array $proposalsIds, \DateTimeImmutable $mostRecentFileModificationDate): bool
    {
        $queryBuilder = $this->_em->createQueryBuilder();
        $queryBuilder
            ->from(from: 'CapcoAppBundle:Post', alias: 'post')
            ->select(select: 'COUNT(post.id)')
            ->innerJoin(join: 'post.proposals', alias: 'proposalNews')
            ->where(predicates: 'proposalNews.id IN (:proposalsIds)')
            ->andWhere(
                $queryBuilder->expr()->orX(
                    'post.updatedAt >= :lastCheck',
                    'post.createdAt >= :lastCheck',
                    'post.publishedAt >= :lastCheck'
                )
            )
            ->setParameter(key: 'proposalsIds', value: $proposalsIds)
            ->setParameter(key: 'lastCheck', value: $mostRecentFileModificationDate, type: Types::DATETIME_IMMUTABLE)
        ;

        $hasNewProposalNews = $queryBuilder->getQuery()->getSingleScalarResult() > 0;
        $this->logger->info(
            message: sprintf(
                'Export command: capco:export:collect-selection:contributions, checking for new proposals news since the last export generation %s',
                $mostRecentFileModificationDate->format(format: 'd-m-Y H:i:s')
            ),
            context: [
                'hasNewProposalNews' => $hasNewProposalNews,
                'stepSlug' => $step->getSlug(),
            ]
        );

        return $hasNewProposalNews;
    }

    /**
     * @param array<int, string> $proposalsIds
     */
    private function hasNewProposalComment(AbstractStep $step, array $proposalsIds, \DateTimeImmutable $mostRecentFileModificationDate): bool
    {
        $queryBuilder = $this->_em->createQueryBuilder();
        $queryBuilder
            ->from(from: 'CapcoAppBundle:ProposalComment', alias: 'proposalComment')
            ->select(select: 'COUNT(proposalComment.id)')
            ->innerJoin(join: 'proposalComment.proposal', alias: 'proposalCommentProposal')
            ->where(predicates: 'proposalCommentProposal.id IN (:proposalsIds)')
            ->andWhere(
                $queryBuilder->expr()->orX(
                    'proposalComment.updatedAt >= :lastCheck',
                    'proposalComment.createdAt >= :lastCheck',
                    'proposalComment.publishedAt >= :lastCheck'
                )
            )
            ->setParameter(key: 'proposalsIds', value: $proposalsIds)
            ->setParameter(key: 'lastCheck', value: $mostRecentFileModificationDate, type: Types::DATETIME_IMMUTABLE)
        ;

        $hasNewProposalComment = $queryBuilder->getQuery()->getSingleScalarResult() > 0;
        $this->logger->info(
            message: sprintf(
                'Export command: capco:export:collect-selection:contributions, checking for new proposals news since the last export generation %s',
                $mostRecentFileModificationDate->format(format: 'd-m-Y H:i:s')
            ),
            context: [
                'hasNewProposalComment' => $hasNewProposalComment,
                'stepSlug' => $step->getSlug(),
            ]
        );

        return $hasNewProposalComment;
    }
}
