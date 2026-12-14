<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Traits\ContributionRepositoryTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;

/**
 * @method null|Reply find($id, $lockMode = null, $lockVersion = null)
 * @method null|Reply findOneBy(array $criteria, array $orderBy = null)
 * @method Reply[]    findAll()
 * @method Reply[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null) */
class ReplyRepository extends EntityRepository
{
    use ContributionRepositoryTrait;

    public function countPublishedForQuestionnaire(Questionnaire $questionnaire): int
    {
        $rsm = new ResultSetMapping();
        $rsm->addScalarResult(columnName: 'sclr', alias: 'sclr');
        $query = $this->_em
            ->createNativeQuery(
                sql: 'SELECT COUNT(r.id) as sclr FROM reply r USE INDEX (idx_questionnaire_published) WHERE r.published = 1 AND r.is_draft = 0 AND r.questionnaire_id = :questionnaireId',
                rsm: $rsm
            )
            ->setParameter(key: 'questionnaireId', value: $questionnaire->getId())
        ;

        return (int) $query->getSingleScalarResult();
    }

    public function findPaginatedByParticipant(
        Participant $participant,
        ?int $limit = null,
        ?int $offset = null
    ): array {
        return $this->createQueryBuilder(alias: 'r')
            ->where(predicates: 'r.participant = :participant')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->setParameter(key: 'participant', value: $participant)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countByParticipant(Participant $participant): int
    {
        return $this->createQueryBuilder(alias: 'r')
            ->select(select: 'COUNT(r.id)')
            ->where(predicates: 'r.participant = :participant')
            ->setParameter(key: 'participant', value: $participant)
            ->getQuery()
            ->getSingleScalarResult() ?? 0
        ;
    }

    public function countForQuestionnaire(
        Questionnaire $questionnaire,
        bool $includeUnpublished,
        bool $includeDraft
    ): int {
        $rsm = new ResultSetMapping();
        $rsm->addScalarResult(columnName: 'sclr', alias: 'sclr');

        $where = '';
        $where .= $includeUnpublished ? '' : ' r.published = 1 AND';
        $where .= $includeDraft ? '' : ' is_draft = 0 AND';

        $query = $this->_em
            ->createNativeQuery(
                sql: 'SELECT COUNT(r.id) as sclr FROM reply r USE INDEX (idx_questionnaire_published) WHERE'
                    . $where
                    . ' r.questionnaire_id = :questionnaireId',
                rsm: $rsm
            )
            ->setParameter(key: 'questionnaireId', value: $questionnaire->getId())
        ;

        return (int) $query->getSingleScalarResult();
    }

    public function getOneForUserAndQuestionnaire(Questionnaire $questionnaire, User $user): ?Reply
    {
        $qb = $this->getPublishedQueryBuilder()
            ->andWhere('reply.questionnaire = :questionnaire')
            ->andWhere('reply.author = :user')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->setParameter(key: 'user', value: $user)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getByUser(User $user): array
    {
        $qb = $this->getPublishedQueryBuilder()
            ->andWhere('reply.author = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        return $qb->getQuery()->execute();
    }

    public function getByAuthorViewerCanSee(
        ?User $viewer,
        User $user,
        int $limit,
        int $offset
    ): array {
        $qb = $this->getPublishedNonDraftByAuthorQueryBuilder(author: $user);
        $qb = $this->setPublicityConstraints(viewer: $viewer, qb: $qb);

        if (
            null === $viewer
            || (null !== $viewer && ($viewer->getId() !== $user->getId() && !$viewer->isAdmin()))
        ) {
            $qb = $qb->andWhere('reply.private = false');
        }

        $qb = $qb->setMaxResults(maxResults: $limit)->setFirstResult(firstResult: $offset);

        return $qb->getQuery()->getResult();
    }

    public function countRepliesByAuthorViewerCanSee(?User $viewer, User $user): int
    {
        $qb = $this->getPublishedNonDraftByAuthorQueryBuilder(author: $user);
        $qb = $qb->select(select: 'COUNT(reply)');

        $qb = $this->setPublicityConstraints(viewer: $viewer, qb: $qb);

        if (
            null === $viewer
            || (null !== $viewer && ($viewer->getId() !== $user->getId() && !$viewer->isAdmin()))
        ) {
            $qb = $qb->andWhere('reply.private = false');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function countAllByAuthor(User $author): int
    {
        $qb = $this->getPublicPublishedNonDraftByAuthorQueryBuilder(author: $author);
        $qb->select(select: 'count(reply)');

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function getProfileVisibleByAuthorQueryBuilder(?User $viewer, User $author): QueryBuilder
    {
        return $this->setPublicityConstraints(viewer: $viewer, qb: $this->getPublishedNonDraftByAuthorQueryBuilder(author: $author))
            ->andWhere('reply.private = false')
            ->andWhere('reply.completionStatus = :profileCompletionStatus')
            ->andWhere('step.isEnabled = true')
            ->setParameter(key: 'profileCompletionStatus', value: ContributionCompletionStatus::COMPLETED)
        ;
    }

    public function getByAuthor(User $author): iterable
    {
        $qb = $this->getPublicPublishedNonDraftByAuthorQueryBuilder(author: $author);

        return $qb->getQuery()->getResult();
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'r');
        $qb->where(predicates: 'r.id IN (:ids)')->setParameter(key: 'ids', value: $ids);

        return $qb->getQuery()->getResult();
    }

    public function hydrateFromIdsByTerm(array $ids, string $term): array
    {
        $qb = $this->createQueryBuilder(alias: 'r');
        $qb->where(predicates: 'r.id IN (:ids)')
            ->join(join: 'r.author', alias: 'a')
            ->andWhere('a.username LIKE :term')
            ->setParameters(parameters: ['ids' => $ids, 'term' => "%{$term}%"])
        ;

        return $qb->getQuery()->getResult();
    }

    public function findByQuestionnaire(
        Questionnaire $questionnaire,
        int $offset,
        int $limit,
        bool $includeUnpublished,
        bool $includeDraft
    ): array {
        $where = '';
        $where .= $includeUnpublished ? '' : ' r.published = 1 AND';
        $where .= $includeDraft ? '' : ' is_draft = 0 AND';

        $rsm = new ResultSetMapping();
        $rsm->addScalarResult(columnName: 'id', alias: 'id');

        // Using an ORDER BY "date" will trigger a filesort
        // This make the query too slow for such a huge table
        $nativeQuery = $this->getEntityManager()
            ->createNativeQuery(
                sql: 'SELECT r.id FROM reply r USE INDEX (idx_questionnaire_published) WHERE'
                    . $where
                    . ' r.questionnaire_id = :questionnaire LIMIT :offset, :limit',
                rsm: $rsm
            )
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->setParameter(key: 'offset', value: $offset)
            ->setParameter(key: 'limit', value: $limit)
        ;

        $result = $nativeQuery->execute();
        $ids = [];

        foreach ($result as $key => $data) {
            $ids[$key] = $data['id'];
        }

        return $this->hydrateFromIds(ids: $result);
    }

    public function findAllByAuthor(User $user): array
    {
        $qb = $this->createQueryBuilder(alias: 'r');
        $qb->andWhere('r.author = :author')->setParameter(key: 'author', value: $user);

        return $qb->getQuery()->getResult();
    }

    public function getForUserAndQuestionnaire(
        Questionnaire $questionnaire,
        User $user,
        bool $excludePrivate = false,
        ?int $limit = null,
        ?int $offset = null
    ): Collection {
        $qb = $this->createQueryBuilder(alias: 'reply')
            ->andWhere('reply.questionnaire = :questionnaire')
            ->andWhere('reply.author = :user')
            ->addOrderBy(sort: 'reply.publishedAt', order: 'DESC')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->setParameter(key: 'user', value: $user)
        ;

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }
        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if ($excludePrivate) {
            $qb->andWhere('reply.private = :private')->setParameter(key: 'private', value: false);
        }

        return new ArrayCollection(elements: $qb->getQuery()->getResult());
    }

    public function getEnabledByQuestionnaireAsArray(Questionnaire $questionnaire): array
    {
        $qb = $this->createQueryBuilder(alias: 'reply')
            ->addSelect(select: 'author')
            ->innerJoin(join: 'reply.author', alias: 'author')
            ->andWhere('reply.questionnaire = :questionnaire')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
        ;

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * @return array<mixed>
     */
    public function getEnabledAnonymousByQuestionnaireAsArray(Questionnaire $questionnaire): array
    {
        $qb = $this->createQueryBuilder(alias: 'reply')
            ->addSelect(select: 'p')
            ->andWhere('reply.questionnaire = :questionnaire')
            ->andWhere('reply.author IS NULL')
            ->join(join: 'reply.participant', alias: 'p')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function countByAuthorAndProject(User $author, Project $project): int
    {
        $qb = $this->getPublishedQueryBuilder()
            ->select(select: 'COUNT(reply)')
            ->leftJoin(join: 'reply.questionnaire', alias: 'questionnaire')
            ->andWhere('questionnaire.step IN (:steps)')
            ->andWhere('reply.author = :author')
            ->andWhere('reply.draft = false')
            ->setParameter(
                key: 'steps',
                value: array_filter(array: $project->getRealSteps(), callback: fn ($step) => $step instanceof QuestionnaireStep)
            )
            ->setParameter(key: 'author', value: $author)
        ;

        return $qb
            ->getQuery()
            ->useQueryCache(bool: true)
            ->getSingleScalarResult()
        ;
    }

    public function countByAuthorAndStep(User $author, QuestionnaireStep $step): int
    {
        // TODO: avoid leftJoin here would be better for perf
        $qb = $this->getPublishedQueryBuilder()
            ->select(select: 'COUNT(reply)')
            ->leftJoin(join: 'reply.questionnaire', alias: 'questionnaire')
            ->andWhere('reply.draft = false')
            ->andWhere('questionnaire.step = :step')
            ->andWhere('reply.author = :author')
            ->setParameter(key: 'step', value: $step)
            ->setParameter(key: 'author', value: $author)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countRepliesByStep(QuestionnaireStep $step): int
    {
        // TODO: avoid leftJoin here would be better for perf
        $qb = $this->getPublishedQueryBuilder()
            ->select(select: 'COUNT(reply)')
            ->leftJoin(join: 'reply.questionnaire', alias: 'questionnaire')
            ->andWhere('questionnaire.step = :step')
            ->setParameter(key: 'step', value: $step)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function countAll(): int
    {
        return (int) $this->createQueryBuilder(alias: 'q')
            ->select(select: 'COUNT(q.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function countAnonymous(): int
    {
        $qb = $this->createQueryBuilder(alias: 'r')
            ->select(select: 'COUNT(r.id)')
            ->where(predicates: 'r.author IS NULL')
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<Reply>
     */
    public function getQuestionnaireAnonymousRepliesWithDistinctEmails(Questionnaire $questionnaire, int $offset, int $limit): array
    {
        $qb = $this->createQueryBuilder(alias: 'reply')
            ->join(join: 'reply.participant', alias: 'participant')
            ->andWhere('reply.questionnaire = :questionnaire')
            ->andWhere('reply.published = 1')
            ->andWhere('participant.email IS NOT NULL')
            ->andWhere('reply.author IS NULL')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->groupBy(groupBy: 'participant.email')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return float|int|mixed|string
     *
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function hasNewAnonymousReplies(Questionnaire $questionnaire, \DateTime $oldestUpdateDate): mixed
    {
        $qb = $this->createQueryBuilder(alias: 'reply')
            ->select(select: 'count(reply.id)')
            ->join(join: 'reply.participant', alias: 'participant')
            ->andWhere('reply.author IS NULL')
            ->andWhere('reply.questionnaire = :questionnaire')
            ->andWhere('reply.published = 1')
            ->andWhere('reply.updatedAt >= :oldestUpdateDate')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->setParameter(key: 'oldestUpdateDate', value: $oldestUpdateDate->format(format: 'Y-m-d H:i:s'))
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function countByConfirmedParticipantEmail(string $email, Questionnaire $questionnaire): int
    {
        $qb = $this->createQueryBuilder(alias: 'qb')
            ->select(select: 'COUNT(qb.id)')
            ->join(join: 'qb.participant', alias: 'p')
            ->where(predicates: 'p.email = :email')
            ->andWhere('p.confirmationToken IS NULL')
            ->andWhere('qb.questionnaire = :questionnaire')
            ->setParameter(key: 'email', value: $email)
            ->setParameter(key: 'questionnaire', value: $questionnaire)
        ;

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<Reply>
     */
    public function findExistingContributorByQuestionnaireAndPhoneNumber(Questionnaire $questionnaire, string $phone, ContributorInterface $contributor): array
    {
        $participantFilter = '';
        $userFilter = '';

        if ($contributor instanceof Participant) {
            $participantFilter = ' AND participant <> :contributor';
        }

        if ($contributor instanceof User) {
            $userFilter = ' AND author <> :contributor';
        }

        $qb = $this->createQueryBuilder(alias: 'r')
            ->leftJoin(join: 'r.participant', alias: 'participant')
            ->leftJoin(join: 'r.author', alias: 'author')
            ->where(predicates: 'participant.phone = :phone AND participant.phoneConfirmed = 1' . $participantFilter)
            ->orWhere('author.phone = :phone AND author.phoneConfirmed = 1' . $userFilter)
            ->andWhere('r.questionnaire = :questionnaire')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->setParameter(key: 'phone', value: $phone)
            ->setParameter(key: 'contributor', value: $contributor)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<Reply>
     */
    public function findRepliesByParticipantTokenAndQuestionnaire(string $participantToken, Questionnaire $questionnaire): array
    {
        $qb = $this->createQueryBuilder(alias: 'reply')
            ->leftJoin(join: 'reply.participant', alias: 'participant')
            ->where(predicates: 'reply.questionnaire = :questionnaire')
            ->andWhere('reply.completionStatus = :completionStatus')
            ->andWhere('participant.token = :participantToken')
            ->setParameter(key: 'participantToken', value: $participantToken)
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->setParameter(key: 'completionStatus', value: ContributionCompletionStatus::MISSING_REQUIREMENTS)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<Reply>
     */
    public function getQuestionnaireAnonymousReplies(Questionnaire $questionnaire, int $offset, int $limit): array
    {
        $qb = $this->createQueryBuilder(alias: 'reply')
            ->join(join: 'reply.participant', alias: 'p')
            ->andWhere('reply.questionnaire = :questionnaire')
            ->andWhere('reply.published = 1')
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->groupBy(groupBy: 'p.id')
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return Reply[]
     */
    public function getBatchOfReplies(string $questionnaireId, int $offset, int $limit): array
    {
        $qb = $this->createQueryBuilder(alias: 'reply')
            ->select(select: 'reply')
            ->where(predicates: 'reply.questionnaire = :questionnaireId')
            ->setParameter(key: 'questionnaireId', value: $questionnaireId)
            ->orderBy(sort: 'reply.id', order: 'ASC')
            ->setMaxResults(maxResults: $limit)
            ->setFirstResult(firstResult: $offset)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<Reply>
     */
    public function findByParticipantEmail(string $participantEmail, Questionnaire $questionnaire): array
    {
        return $this->createQueryBuilder(alias: 'reply')
            ->join(join: 'reply.participant', alias: 'participant')
            ->where(predicates: 'participant.email = :participantEmail')
            ->andWhere('participant.confirmationToken IS NULL')
            ->andWhere('reply.questionnaire = :questionnaire')
            ->setParameters(parameters: [
                'participantEmail' => $participantEmail,
                'questionnaire' => $questionnaire,
            ])
            ->getQuery()
            ->getResult()
        ;
    }

    protected function getPublishedQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'reply')->andWhere('reply.published = true');
    }

    private function getPublishedNonDraftByAuthorQueryBuilder(User $author): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'reply')
            ->leftJoin(join: 'reply.questionnaire', alias: 'questionnaire')
            ->leftJoin(join: 'questionnaire.step', alias: 'step')
            ->leftJoin(join: 'step.projectAbstractStep', alias: 'abstractstep')
            ->leftJoin(join: 'abstractstep.project', alias: 'pro')
            ->leftJoin(join: 'pro.restrictedViewerGroups', alias: 'prvg')
            ->leftJoin(join: 'pro.authors', alias: 'pr_au')

            ->andWhere('reply.published = true')
            ->andWhere('reply.author = :author')
            ->andWhere('reply.draft = false')
            ->setParameter(key: 'author', value: $author)
        ;
    }

    private function setPublicityConstraints(?User $viewer, QueryBuilder $qb): QueryBuilder
    {
        if (null !== $viewer) {
            $qb = $this->getContributionsViewerCanSee(qb: $qb, viewer: $viewer);
            $qb->setParameter(key: ':viewer', value: $viewer);
        } else {
            $qb->andWhere(
                $qb->expr()->eq(x: 'pro.visibility', y: ProjectVisibilityMode::VISIBILITY_PUBLIC)
            );
        }

        return $qb;
    }

    private function getPublicPublishedNonDraftByAuthorQueryBuilder(User $author): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'reply')
            ->andWhere('reply.published = true')
            ->andWhere('reply.author = :author')
            ->andWhere('reply.draft = false')
            ->setParameter(key: 'author', value: $author)
        ;
    }
}
