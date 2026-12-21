<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\SiteSettings;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|SiteSettings find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|SiteSettings findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method SiteSettings[] findAll()
 *
 * @phpstan-method SiteSettings[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class SiteSettingsRepository extends EntityRepository
{
    public function findSiteSetting(): ?SiteSettings
    {
        return $this->findAll()[0] ?? null;
    }
}
