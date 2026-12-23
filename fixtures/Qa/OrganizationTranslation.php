<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Organization\OrganizationTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'organizationCypressFr' => static function (PlatformFixtures $fixtures): Generator {
        $organizationTranslation = new OrganizationTranslation();

        yield $organizationTranslation;
        $organizationTranslation->setLocale(locale: 'fr-FR');
        $organizationTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'organizationCypress', class: TranslatableInterface::class));
        $organizationTranslation->setTitle(title: 'Organisation Cypress');
        $organizationTranslation->setBody(body: 'Description cypress');
    };

    yield 'organizationCypressEn' => static function (PlatformFixtures $fixtures): Generator {
        $organizationTranslation = new OrganizationTranslation();

        yield $organizationTranslation;
        $organizationTranslation->setLocale(locale: 'en-EN');
        $organizationTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'organizationCypress', class: TranslatableInterface::class));
        $organizationTranslation->setTitle(title: 'Organisation Cypress in english');
        $organizationTranslation->setBody(body: 'Description cypress in english');
    };
})();
