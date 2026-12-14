<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Exception\LocaleConfigurationException;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMException;
use Doctrine\ORM\QueryBuilder;

/**
 * Class LocaleRepository.
 */
class LocaleRepository extends EntityRepository
{
    private const ORDER = ['code' => 'ASC'];
    private const RECETTE_KEY = 'ur-IN';

    public function findAll(bool $isSuperAdmin = false)
    {
        $qb = $this->createQueryBuilder(alias: 'l')->orderBy(sort: 'l.code', order: 'ASC');
        if (!$isSuperAdmin) {
            self::filterOutRecette(qb: $qb);
        }

        return $qb->getQuery()->getResult();
    }

    public function getValidCode(?string $userLocaleCode = null): string
    {
        $validCode = null;
        if ($userLocaleCode && $this->isCodePublished(userLocaleCode: $userLocaleCode)) {
            $validCode = $userLocaleCode;
        }
        if (null === $validCode && $userLocaleCode) {
            $validCode = $this->getSimilarCode(userCode: $userLocaleCode);
        }
        if (null === $validCode) {
            $validCode = $this->getDefaultCode();
        }

        return $validCode;
    }

    public function findEnabledLocalesCodes(): array
    {
        $mappedValues = [];

        foreach ($this->findEnabledLocales() as $key => $locale) {
            $mappedValues[$key] = $locale->getCode();
        }

        return $mappedValues;
    }

    public function findEnabledLocales(): array
    {
        return $this->findBy(criteria: ['enabled' => true], orderBy: self::ORDER);
    }

    public function findPublishedLocales(bool $isSuperAdmin = false): array
    {
        $qb = $this->createQueryBuilder(alias: 'l');
        $qb->andWhere('l.published = true')->orderBy(sort: 'l.code', order: 'ASC');
        if (!$isSuperAdmin) {
            self::filterOutRecette(qb: $qb);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @throws LocaleConfigurationException
     * @throws ORMException
     * @throws OptimisticLockException
     */
    public function findDefaultLocale(): Locale
    {
        /** @var Locale $defaultLocale */
        $defaultLocale = $this->findOneBy(criteria: ['default' => true]);
        if (!$defaultLocale) {
            $defaultLocale = new Locale(code: 'fr-FR', traductionKey: 'french');
            $defaultLocale->enable();
            $defaultLocale->publish();
            $defaultLocale->setDefault();
            $em = $this->getEntityManager();
            $em->persist(entity: $defaultLocale);
            $em->flush();

            throw new LocaleConfigurationException(message: LocaleConfigurationException::MESSAGE_DEFAULT_NONE);
        }

        return $defaultLocale;
    }

    public function getDefaultCode(): string
    {
        $qb = $this->createQueryBuilder(alias: 'l');
        $qb->select(select: 'l.code')->where(predicates: 'l.default = true');

        try {
            return $qb->getQuery()->getSingleResult()['code'];
        } catch (NoResultException) {
            throw new LocaleConfigurationException(message: LocaleConfigurationException::MESSAGE_DEFAULT_NONE);
        } catch (NonUniqueResultException) {
            throw new LocaleConfigurationException(message: LocaleConfigurationException::MESSAGE_DEFAULT_SEVERAL);
        }
    }

    public function isCodePublished(string $userLocaleCode): bool
    {
        $qb = $this->createQueryBuilder(alias: 'l');
        $qb->select(select: 'COUNT(l.id)')
            ->where(predicates: 'l.code = :userCode')
            ->andWhere('l.published = true')
            ->setParameter(key: 'userCode', value: $userLocaleCode)
        ;

        return 0 < $qb->getQuery()->getSingleScalarResult();
    }

    public function isCodeEnabled(string $userLocaleCode): bool
    {
        $qb = $this->createQueryBuilder(alias: 'l');
        $qb->select(select: 'COUNT(l.id)')
            ->where(predicates: 'l.code = :userCode')
            ->andWhere('l.enabled = true')
            ->setParameter(key: 'userCode', value: $userLocaleCode)
        ;

        return 0 < $qb->getQuery()->getSingleScalarResult();
    }

    // recette locale only for super admin
    private static function filterOutRecette(QueryBuilder $qb): void
    {
        $qb->andWhere('l.code != :code')->setParameter(key: 'code', value: self::RECETTE_KEY);
    }

    private function getSimilarCode(string $userCode): ?string
    {
        $qb = $this->createQueryBuilder(alias: 'l');
        $qb->select(select: 'l.code')
            ->where(predicates: 'l.code LIKE :firstPartOfCode')
            ->setParameter(key: 'firstPartOfCode', value: sprintf('%s%%', substr(string: $userCode, offset: 0, length: 2)))
        ;

        try {
            $result = $qb->getQuery()->getOneOrNullResult();

            if (\is_array(value: $result) && isset($result['code'])) {
                return $result['code'];
            }

            return \is_string(value: $result) ? $result : null;
        } catch (NonUniqueResultException) {
            // todo handle request for en-AUS while we have en-US and en-GB
        }

        return null;
    }
}
