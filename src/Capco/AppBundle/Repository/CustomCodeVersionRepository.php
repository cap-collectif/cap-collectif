<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\CustomCodeVersion;
use Doctrine\ORM\EntityRepository;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

/**
 * @method null|CustomCodeVersion find($id, $lockMode = null, $lockVersion = null)
 */
class CustomCodeVersionRepository extends EntityRepository
{
    /**
     * @return CustomCodeVersion[]
     */
    public function findLatestByKeyname(string $keyname, int $limit = 20): array
    {
        return $this->createQueryBuilder(alias: 'version')
            ->andWhere('version.keyname = :keyname')
            ->setParameter(key: 'keyname', value: $keyname)
            ->orderBy(sort: 'version.createdAt', order: 'DESC')
            ->addOrderBy(sort: 'version.id', order: 'DESC')
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findLatestMetadataByKeyname(string $keyname, int $limit = 20, int $offset = 0): array
    {
        $versions = $this->createQueryBuilder(alias: 'version')
            ->select(
                'version.id',
                'version.keyname',
                'version.title',
                'version.authorName',
                'version.description',
                'version.referenceUrl',
                'version.contentHash',
                'version.previousContentHash',
                'version.type',
                'version.createdByUserId',
                'version.createdAt'
            )
            ->andWhere('version.keyname = :keyname')
            ->setParameter(key: 'keyname', value: $keyname)
            ->orderBy(sort: 'version.createdAt', order: 'DESC')
            ->addOrderBy(sort: 'version.id', order: 'DESC')
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getArrayResult()
        ;

        $transform = static function (array $version): array {
            $version['id'] = GlobalId::toGlobalId(type: 'CustomCodeVersion', id: $version['id']);
            $version['content'] = null;
            $version['restoredFromVersion'] = null;

            return $version;
        };

        $mappedVersions = [];

        foreach ($versions as $key => $version) {
            $mappedVersions[$key] = $transform(version: $version);
        }

        return $mappedVersions;
    }

    public function countByKeyname(string $keyname): int
    {
        return (int) $this->createQueryBuilder(alias: 'version')
            ->select(select: 'COUNT(version.id)')
            ->andWhere('version.keyname = :keyname')
            ->setParameter(key: 'keyname', value: $keyname)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }
}
