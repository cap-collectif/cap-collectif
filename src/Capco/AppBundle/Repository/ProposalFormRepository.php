<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questions\SectionQuestion;
use Capco\AppBundle\Enum\ProposalFormAffiliation;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\QueryBuilder;

class ProposalFormRepository extends EntityRepository
{
    /**
     * @return mixed
     *
     * @throws NonUniqueResultException
     */
    public function getOne(mixed $id)
    {
        $qb = $this->createQueryBuilder(alias: 'pf')
            ->addSelect('pf', 'p', 'q')
            ->leftJoin(join: 'pf.proposals', alias: 'p')
            ->leftJoin(join: 'pf.questions', alias: 'q')
            ->andWhere('pf.id = :id')
            ->setParameter(key: 'id', value: $id)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * @param array<int, string> $proposalsIds
     *
     * @return array<int|string, array<int, mixed>>
     */
    public function getQuestionsResponsesByProposalsIds(array $proposalsIds): array
    {
        $qbAbstractQuestion = $this->_em->createQueryBuilder();
        $qbAbstractQuestion
            ->from(from: 'CapcoAppBundle:Questions\AbstractQuestion', alias: 'aq')
            ->select(select: 'q.id, q.title')
            ->leftJoin(join: 'aq.questionnaireAbstractQuestion', alias: 'qaq')
            ->leftJoin(join: 'qaq.question', alias: 'q')
            ->leftJoin(join: 'q.responses', alias: 'r')
            ->leftJoin(join: 'qaq.proposalForm', alias: 'pf')
            ->leftJoin(join: 'pf.proposals', alias: 'p')
            ->where(predicates: 'p.id IN (:proposalsIds)')
            ->setParameter(key: 'proposalsIds', value: $proposalsIds)
            ->andWhere('q NOT INSTANCE OF :sectionQuestion')
            ->setParameter(key: 'sectionQuestion', value: $this->_em->getClassMetadata(className: SectionQuestion::class))
        ;

        $questions = $qbAbstractQuestion->getQuery()->getResult();
        $questionTitles = [];
        foreach ($questions as $question) {
            $questionTitles[$question['id']] = $question['title'];
        }

        $questionIds = array_keys(array: $questionTitles);

        $qbMediaResponse = $this->_em->createQueryBuilder();
        $qbMediaResponse
            ->from(from: 'CapcoAppBundle:Responses\MediaResponse', alias: 'mr')
            ->select('q.id as question_id', 'q.title', 'mr as responses')
            ->leftJoin(join: 'mr.question', alias: 'q')
            ->where(predicates: 'q.id IN (:questions)')
            ->andWhere('mr.user IS NOT NULL')
            ->setParameter(key: 'questions', value: $questionIds)
        ;
        $mediaResponses = $qbMediaResponse->getQuery()->getResult();

        $qbAbstractResponse = $this->_em->createQueryBuilder();
        $qbAbstractResponse
            ->from(from: 'CapcoAppBundle:Responses\ValueResponse', alias: 'vr')
            ->select('q.id as question_id', 'q.title', 'vr as responses')
            ->leftJoin(join: 'vr.question', alias: 'q')
            ->where(predicates: 'q.id IN (:questions)')
            ->andWhere('vr.user IS NOT NULL')
            ->setParameter(key: 'questions', value: $questionIds)
        ;
        $valueResponses = $qbAbstractResponse->getQuery()->getResult();

        $results = array_merge($valueResponses, $mediaResponses);

        usort(
            array: $results,
            callback: static fn ($a, $b) => strcmp(
                string1: $a['responses']->getQuestion()?->getTemporaryId() ?? '',
                string2: $b['responses']->getQuestion()?->getTemporaryId() ?? ''
            )
        );
        $mappedResults = [];
        foreach ($questionTitles as $title) {
            $mappedResults[$title] = [];
        }

        foreach ($results as $result) {
            $mappedResults[$result['title']][] = $result['responses'];
        }

        return $mappedResults;
    }

    public function searchByTerm(string $term): array
    {
        $qb = $this->createQueryBuilder(alias: 'f');
        $qb->andWhere(
            $qb
                ->expr()
                ->andX(
                    x: $qb->expr()->like(x: 'f.title', y: $qb->expr()->literal(literal: '%' . $term . '%')),
                )
        );

        return $qb->getQuery()->getResult();
    }

    public function allocateNextProposalReference(string $formId): ?int
    {
        $connection = $this->_em->getConnection();
        $updatedRows = $connection->executeStatement(
            sql: 'UPDATE proposal_form SET last_proposal_reference = LAST_INSERT_ID(last_proposal_reference + 1) WHERE id = :form_id',
            params: ['form_id' => $formId]
        );

        if (0 === $updatedRows) {
            return null;
        }

        return (int) $connection->lastInsertId();
    }

    public function synchronizeLastProposalReference(string $formId, int $reference): void
    {
        $this->_em->getConnection()->executeStatement(
            sql: 'UPDATE proposal_form SET last_proposal_reference = GREATEST(last_proposal_reference, :reference) WHERE id = :form_id',
            params: ['form_id' => $formId, 'reference' => $reference]
        );
    }

    public function getAll(
        ?int $offset,
        ?int $limit,
        ?array $affiliations,
        ?User $user,
        ?string $query,
        ?string $orderByField,
        ?string $orderByDirection,
        bool $availableOnly = false
    ) {
        $qb = $this->allQueryBuilder(affiliations: $affiliations, user: $user, query: $query, availableOnly: $availableOnly);

        if ($orderByField) {
            $qb->orderBy(sort: "pf.{$orderByField}", order: $orderByDirection);
        }
        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }
        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb->getQuery()->execute();
    }

    public function countAll(
        ?array $affiliations,
        ?User $user,
        ?string $query,
        bool $availableOnly = false
    ): int {
        $qb = $this->allQueryBuilder(affiliations: $affiliations, user: $user, query: $query, availableOnly: $availableOnly);

        $qb->select(select: 'count(pf.id)');

        return $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @param array<string, mixed> $options
     */
    public function getByOwner(Owner $owner, int $offset, int $limit, array $options): array
    {
        $qb = $this->getByOwnerQueryBuilder(owner: $owner);
        if ($query = $options['query']) {
            $qb->andWhere('p.title LIKE :query');
            $qb->setParameter(key: 'query', value: "%{$query}%");
        }
        if ($options['availableOnly']) {
            $qb->andWhere('p.step IS NULL');
        }

        return $qb
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    public function countByOwner(Owner $owner): int
    {
        return $this->getByOwnerQueryBuilder(owner: $owner)
            ->select(select: 'count(p.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getNumberOfMessagesSent(ProposalForm $form): int
    {
        $result = $this->createQueryBuilder(alias: 'pf')
            ->select(select: 'SUM(ps.nbrOfMessagesSentToAuthor)')
            ->leftJoin(join: 'pf.proposals', alias: 'p')
            ->leftJoin(join: 'p.statistics', alias: 'ps')
            ->andWhere('pf.id = :form_id')
            ->setParameter(key: 'form_id', value: $form->getId())
            ->getQuery()
            ->getSingleScalarResult()
        ;

        return $result ?? 0;
    }

    private function allQueryBuilder(
        ?array $affiliations,
        ?User $user,
        ?string $query,
        bool $availableOnly = false
    ): QueryBuilder {
        $qb = $this->createQueryBuilder(alias: 'pf');

        if ($query) {
            $qb->where(predicates: 'pf.title LIKE :query');
            $qb->setParameter(key: 'query', value: "%{$query}%");
        }
        if ($availableOnly) {
            $qb->andWhere('pf.step IS NULL');
        }

        if ($affiliations && \in_array(needle: ProposalFormAffiliation::OWNER, haystack: $affiliations) && $user) {
            $qb->join(join: 'pf.owner', alias: 'o');
            $qb->andWhere('pf.owner = :user');
            $qb->setParameter(key: 'user', value: $user);
        }

        return $qb;
    }

    private function getByOwnerQueryBuilder(Owner $owner): QueryBuilder
    {
        $ownerField = $owner instanceof User ? 'p.owner' : 'p.organizationOwner';

        return $this->createQueryBuilder(alias: 'p')
            ->where(predicates: "{$ownerField} = :owner")
            ->setParameter(key: 'owner', value: $owner)
        ;
    }
}
