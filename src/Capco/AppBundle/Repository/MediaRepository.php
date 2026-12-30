<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Media;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @method null|Media find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|Media findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method Media[] findAll()
 *
 * @phpstan-method Media[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 *
 * @extends EntityRepository<Media>
 */
class MediaRepository extends EntityRepository
{
    /**
     * @return array<Media>
     */
    public function findByProviderReferencePrefix(string $providerName, string $providerReferencePrefix): array
    {
        return $this->createQueryBuilder(alias: 'm')
            ->andWhere('m.providerName = :providerName')
            ->andWhere('m.providerReference LIKE :providerReferencePrefix')
            ->setParameter(key: 'providerName', value: $providerName)
            ->setParameter(key: 'providerReferencePrefix', value: $providerReferencePrefix . '%')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return array<Media> list of Media entities that belong to default categories
     */
    public function getAllDefaultCategoryImages(): array
    {
        $mediaName = [
            'media-securite',
            'media-proprete',
            'media-environnement',
            'media-jeunesse',
            'media-sport',
            'media-pmr',
            'media-sante',
            'media-agriculture',
            'media-mobilite',
            'media-attractivite',
            'media-solidarite',
            'media-culture',
            'media-urbanisme',
            'media-qualite-de-vie',
            'media-scolarite',
        ];
        $qb = $this->createQueryBuilder(alias: 'm')
            ->andWhere('m.name IN (:names)')
            ->setParameter(key: 'names', value: $mediaName)
        ;

        // @var array<Media>
        return $qb->getQuery()->getResult();
    }

    /**
     * @return Paginator<Media>
     */
    public function getWithoutCategoryPaginated(
        int $offset = 0,
        int $limit = 10,
        ?string $term = null,
        ?bool $showProfilePictures = true,
    ): Paginator {
        $qb = $this->getQueryBuilderWithoutCategory(term: $term, showProfilePictures: $showProfilePictures)
            ->setFirstResult(firstResult: $offset)
            ->setMaxResults(maxResults: $limit)
        ;

        return new Paginator(query: $qb);
    }

    /**
     * @return array<Media>
     */
    public function getWithoutCategory(): array
    {
        // @var array<Media>
        return $this->getQueryBuilderWithoutCategory()->getQuery()->getResult();
    }

    public function countAllWithoutCategory(?string $term = null, ?bool $showProfilePictures = true): int
    {
        $qb = $this->getQueryBuilderWithoutCategory(term: $term, showProfilePictures: $showProfilePictures)->select(select: 'COUNT(m.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function getQueryBuilderWithoutCategory(?string $term = null, ?bool $showProfilePictures = true): QueryBuilder
    {
        $qb = $this->createQueryBuilder(alias: 'm')
            ->leftJoin(join: 'CapcoAppBundle:CategoryImage', alias: 'ci', conditionType: 'WITH', condition: 'm.id = ci.image')
            ->andWhere('ci.image IS NULL')
            ->andWhere('m.context IS NULL OR m.context <> :voiceContext')
            ->setParameter(key: 'voiceContext', value: Media::VOCAL_CONTRIBUTION_CONTEXT)
            ->orderBy(sort: 'm.createdAt', order: 'DESC')
            ->addOrderBy(sort: 'm.id', order: 'DESC')
        ;

        if ($term) {
            $qb->andWhere('m.name LIKE :term')->setParameter(key: 'term', value: '%' . $term . '%');
        }

        if (!$showProfilePictures) {
            $qb->leftJoin(join: 'CapcoUserBundle:User', alias: 'u', conditionType: 'WITH', condition: 'u.media = m.id');
            $qb->andWhere('u.id IS NULL');
        }

        return $qb;
    }
}
