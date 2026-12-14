<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\Tools\Pagination\Paginator;

class AbstractVoteRepository extends EntityRepository
{
    public function countPublished(): int
    {
        return $this->createQueryBuilder(alias: 'v')
            ->select(select: 'COUNT(DISTINCT v.id)')
            ->andWhere('v.published = true')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countUnpublished(): int
    {
        return $this->createQueryBuilder(alias: 'v')
            ->select(select: 'COUNT(DISTINCT v.id)')
            ->andWhere('v.published = false')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function countAllByAuthor(User $user): int
    {
        $qb = $this->createQueryBuilder(alias: 'v');
        $qb->select(select: 'count(DISTINCT v)')
            ->andWhere('v.user = :author')
            ->setParameter(key: 'author', value: $user)
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function findAllVotes(int $limit, int $offset): Paginator
    {
        $qb = $this->createQueryBuilder(alias: 'v');

        $qb->andWhere('v.published = true');

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        return new Paginator(query: $qb);
    }

    /**
     * Find all votes by author, only the public one.
     *
     * @see https://www.doctrine-project.org/projects/doctrine-orm/en/2.6/reference/native-sql.html
     */
    public function findAllByAuthor(User $user, int $limit = 100, int $offset = 0): array
    {
        $sqlRequest
            = 'SELECT * FROM votes WHERE (private = 0 OR private IS NULL) AND voter_id = :user_id LIMIT :offset, :limit';

        $rsm = new ResultSetMapping();
        $rsm->addEntityResult(class: AbstractVote::class, alias: 'v');
        $rsm->addFieldResult(alias: 'v', columnName: 'id', fieldName: 'id');
        $rsm->addFieldResult(alias: 'v', columnName: 'created_at', fieldName: 'createdAt');
        $rsm->addFieldResult(alias: 'v', columnName: 'publishedAt', fieldName: 'publishedAt');
        $rsm->addFieldResult(alias: 'v', columnName: 'published', fieldName: 'published');
        $rsm->addMetaResult(alias: 'v', columnName: 'comment_id', fieldName: 'comment_id');
        $rsm->addMetaResult(alias: 'v', columnName: 'opinion_id', fieldName: 'opinion_id');
        $rsm->addMetaResult(alias: 'v', columnName: 'argument_id', fieldName: 'argument_id');
        $rsm->addMetaResult(alias: 'v', columnName: 'source_id', fieldName: 'source_id');
        $rsm->addMetaResult(alias: 'v', columnName: 'proposal_id', fieldName: 'proposal_id');
        $rsm->addMetaResult(alias: 'v', columnName: 'voter_id', fieldName: 'voter_id');
        $rsm->addMetaResult(alias: 'v', columnName: 'private', fieldName: 'private');
        $rsm->addMetaResult(alias: 'v', columnName: 'value', fieldName: 'value');
        $rsm->addMetaResult(alias: 'v', columnName: 'selection_step_id', fieldName: 'selection_step_id');
        $rsm->addMetaResult(alias: 'v', columnName: 'collect_step_id', fieldName: 'collect_step_id');
        $rsm->addMetaResult(alias: 'v', columnName: 'opinion_version_id', fieldName: 'opinion_version_id');
        $rsm->addMetaResult(alias: 'v', columnName: 'voteType', fieldName: 'voteType');
        $rsm->setDiscriminatorColumn(alias: 'v', discrColumn: 'voteType');

        $nativeQuery = $this->getEntityManager()
            ->createNativeQuery(sql: $sqlRequest, rsm: $rsm)
            ->setParameter(key: 'user_id', value: $user->getId())
            ->setParameter(key: 'offset', value: $offset)
            ->setParameter(key: 'limit', value: $limit)
        ;

        return $nativeQuery->execute();
    }

    /**
     * Gets the history of votes for a certain related item.
     */
    public function getHistoryFor(mixed $objectType, mixed $object)
    {
        $qb = $this->getEntityManager()
            ->createQueryBuilder()
            ->from(from: sprintf('Capco\AppBundle\Entity\%sVote', ucfirst(string: (string) $objectType)), alias: 'v')
            ->andWhere('v.published = true')
            ->addOrderBy(sort: 'v.createdAt', order: 'ASC')
        ;
        if (\in_array(needle: $objectType, haystack: ['opinion', 'opinionVersion'], strict: true)) {
            $qb->addOrderBy(sort: 'v.updatedAt', order: 'ASC')
                ->addSelect('v.updatedAt', 'v.value')
                ->andWhere(sprintf('v.%s = :object', $objectType))
                ->setParameter(key: 'object', value: $object)
            ;
        }

        $votes = $qb->getQuery()->getScalarResult();
        $result = [];
        $counts = ['date' => '', '-1' => 0, '0' => 0, '1' => 0];

        foreach ($votes as $i => $vote) {
            if (isset($counts[$vote['value']])) {
                ++$counts[$vote['value']];
                $counts['date'] = (new \DateTime(
                    datetime: $vote['updatedAt'] ?? $vote['createdAt']
                ))->getTimestamp();
                $result[] = array_values(array: $counts);
            }
        }

        return $result;
    }

    public function getByObjectUser($objectType, $object, $user)
    {
        $qb = $this->getEntityManager()
            ->createQueryBuilder()
            ->from(from: sprintf('Capco\AppBundle\Entity\%sVote', ucfirst(string: (string) $objectType)), alias: 'v')
            ->andWhere('v.published = true')
        ;
        if (\in_array(needle: $objectType, haystack: ['opinion', 'opinionVersion'], strict: true)) {
            $qb->addSelect(select: 'v.value')
                ->andWhere(sprintf('v.%s = :object', $objectType))
                ->andWhere('v.user = :user')
                ->setParameter(key: 'user', value: $user)
                ->setParameter(key: 'object', value: $object)
            ;
        }

        $result = $qb->getQuery()->getOneOrNullResult();

        return $result ? $result['value'] : null;
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'v');
        $qb->where(predicates: 'v.id IN (:ids)')->setParameter(key: 'ids', value: $ids);

        return $qb->getQuery()->getResult();
    }

    public function getVotesFromConsultationStep(ConsultationStep $step): int
    {
        $consultations = $step->getConsultations();
        if (0 === $consultations->count()) {
            return 0;
        }

        $count = 0;

        foreach ($consultations as $consultation) {
            $count += $this->getVotesFromConsultation(consultation: $consultation);
        }

        return $count;
    }

    public function getVotesFromConsultation(Consultation $consultation)
    {
        $cId = $consultation->getId();

        $sql = "
            SELECT SUM(nb) as result
            FROM (
                SELECT COUNT(v.id) as nb , 'opi' as entity
                FROM votes v
                LEFT JOIN opinion o ON v.opinion_id = o.id
                WHERE o.consultation_id =\"{$cId}\"
                AND v.published = true
                UNION
                SELECT COUNT(v.id) as nb, 'args' as entity
                FROM votes v
                LEFT JOIN argument a ON v.argument_id = a.id
                LEFT JOIN opinion o ON a.opinion_id = o.id
                WHERE o.consultation_id =\"{$cId}\"
                AND v.published = true
                UNION
                SELECT COUNT(v.id) as nb, 'src' as entity
                FROM votes v
                LEFT JOIN source s ON v.source_id = s.id
                LEFT JOIN opinion o ON s.opinion_id = o.id
                WHERE o.consultation_id =\"{$cId}\"
                AND v.published = true
                UNION
                SELECT COUNT(v.id) as nb, 'opv' as entity
                FROM votes v
                LEFT JOIN opinion_version ov ON v.opinion_version_id = ov.id
                LEFT JOIN opinion o ON ov.opinion_id = o.id
                WHERE o.consultation_id =\"{$cId}\"
                AND v.published = true
                UNION
                SELECT COUNT(v.id) as nb, 'aropv' as entity
                FROM votes v
                LEFT JOIN argument a ON v.argument_id = a.id
                LEFT JOIN opinion_version ov ON a.opinion_version_id = ov.id
                LEFT JOIN opinion o ON ov.opinion_id = o.id
                WHERE o.consultation_id =\"{$cId}\"
                AND v.published = true
                UNION
                SELECT COUNT(v.id) as nb, 'srcopv'  as entity
                FROM votes v
                LEFT JOIN source s ON v.source_id = s.id
                LEFT JOIN opinion_version ov ON s.opinion_version_id = ov.id
                LEFT JOIN opinion o ON ov.opinion_id = o.id
                WHERE o.consultation_id =\"{$cId}\"
                AND v.published = true
            ) res
        ";

        return $this->getEntityManager()
            ->getConnection()
            ->executeQuery(sql: $sql)
            ->fetchAll()[0]['result']
        ;
    }

    protected function getQueryBuilder()
    {
        return $this->createQueryBuilder(alias: 'v')->andWhere('v.published = true');
    }
}
