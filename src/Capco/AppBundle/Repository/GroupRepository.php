<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;

class GroupRepository extends EntityRepository
{
    public function getOneByTitle(string $title): ?Group
    {
        $qb = $this->createQueryBuilder(alias: 'g')
            ->andWhere('g.title = :title')
            ->setParameter(key: 'title', value: $title)
        ;

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function getGroupsByUser(User $user): array
    {
        $qb = $this->createQueryBuilder(alias: 'g');
        $qb->leftJoin(join: 'g.userGroups', alias: 'ug')
            ->andWhere('ug.user = :user')
            ->addOrderBy(sort: 'g.createdAt', order: 'ASC')
            ->setParameter(key: 'user', value: $user)
        ;

        return $qb->getQuery()->getResult();
    }

    public function getAllowedUserGroupForProject(
        Project $project,
        ?int $offset = null,
        ?int $limit = null
    ): Paginator {
        $qb = $this->createQueryBuilder(alias: 'g');
        $qb->leftJoin(join: 'g.projectsVisibleByTheGroup', alias: 'p')
            ->andWhere('p.id = :project')
            ->setParameter(key: 'project', value: $project->getId())
        ;
        $query = $qb
            ->getQuery()
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $query);
    }

    public function countGroupsAllowedForProject(Project $project): int
    {
        $qb = $this->createQueryBuilder(alias: 'g');
        $qb->select(select: 'COUNT(g.id)')
            ->leftJoin(join: 'g.projectsVisibleByTheGroup', alias: 'p')
            ->andWhere('p.id = :project')
            ->setParameter(key: 'project', value: $project->getId())
        ;

        return $qb->getQuery()->getSingleScalarResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder(alias: 'g')
            ->select(select: 'count(g.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function getByTerm(?int $offset = null, ?int $limit = null, ?string $term = ''): array
    {
        $qb = $this->createQueryBuilder(alias: 'g')
            ->where(predicates: 'g.title LIKE :term')
            ->setParameters(parameters: ['term' => "%{$term}%"])
        ;

        if ($offset) {
            $qb->setFirstResult(firstResult: $offset);
        }

        if ($limit) {
            $qb->setMaxResults(maxResults: $limit);
        }

        return $qb
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getMembers(Group $group, string $term, ?int $offset = 0, ?int $limit = 10000): array
    {
        $conn = $this->_em->getConnection();
        $sql = <<<'SQL'
                        SELECT *
                        FROM (
                            SELECT TO_BASE64(CONCAT('User:', u1.id)) AS userId, u1.email AS email, u1.username AS username, CONCAT(u1.firstname, ' ', u1.lastname) AS fullname, 'MEMBER' AS type
                            FROM user_group g
                            LEFT JOIN user_in_group uig ON uig.group_id = g.id
                            LEFT JOIN fos_user u1 ON u1.id = uig.user_id
                            WHERE g.id = :groupId and (u1.email like :term OR u1.username like :term OR CONCAT(u1.firstname, ' ', u1.lastname) like :term)
                            UNION
                            SELECT null as id, user_invite.email, '' AS username, '' AS fullname, 'INVITATION' AS type
                            FROM user_invite_groups
                            LEFT JOIN user_invite ON user_invite.id = user_invite_groups.user_invite_id
                            WHERE user_invite_groups.group_id = :groupId AND user_invite.email LIKE :term
                        ) AS RESULTS
                        LIMIT :limit OFFSET :offset
            SQL;

        $stmt = $conn->prepare(sql: $sql);

        $stmt->bindValue(param: 'groupId', value: $group->getId(), type: \PDO::PARAM_STR);
        $stmt->bindValue(param: 'term', value: '%' . $term . '%', type: \PDO::PARAM_STR);
        $stmt->bindValue(param: 'limit', value: $limit, type: \PDO::PARAM_INT);
        $stmt->bindValue(param: 'offset', value: $offset, type: \PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAllAssociative();
    }

    public function countMembers(Group $group, string $term): int
    {
        $conn = $this->_em->getConnection();
        $sql = <<<'SQL'
                        SELECT COUNT(members.email)
                        FROM (
                             SELECT u1.email AS email
                             FROM user_group g
                             LEFT JOIN user_in_group uig ON uig.group_id = g.id
                             LEFT JOIN fos_user u1 ON u1.id = uig.user_id
                             WHERE g.id = :groupId and (u1.email like :term OR u1.username like :term)
                             UNION
                             SELECT user_invite.email
                             FROM user_invite_groups
                             LEFT JOIN user_invite ON user_invite.id = user_invite_groups.user_invite_id
                             WHERE user_invite_groups.group_id = :groupId AND user_invite.email LIKE :term
                        ) AS members
            SQL;
        $stmt = $conn->prepare(sql: $sql);
        $params = ['term' => "%{$term}%", 'groupId' => $group->getId()];
        $stmt->execute(params: $params);

        return $stmt->fetchColumn();
    }
}
