<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Model\TranslatableInterface;
use Capco\UserBundle\Entity\UserTypeTranslation;

return (static function (): Generator {
    yield 'UserType1fr' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType1', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Citoyen');
        $userTypeTranslation->setSlug(slug: 'citoyen');
    };

    yield 'UserType2fr' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType2', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Organisation à but lucratif');
        $userTypeTranslation->setSlug(slug: 'organisation');
    };

    yield 'UserType3fr' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType3', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Organisation à but non lucratif');
        $userTypeTranslation->setSlug(slug: 'organisation-2');
    };

    yield 'UserType4fr' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType4', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Institution');
        $userTypeTranslation->setSlug(slug: 'institution');
    };

    yield 'UserType1en' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType1', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Citizen');
        $userTypeTranslation->setSlug(slug: 'citizen');
    };

    yield 'UserType2en' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType2', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Nonprofit organisation');
        $userTypeTranslation->setSlug(slug: 'nonprofit');
    };

    yield 'UserType3en' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType3', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Business');
        $userTypeTranslation->setSlug(slug: 'business');
    };

    yield 'UserType4en' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType4', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Institution');
        $userTypeTranslation->setSlug(slug: 'institution-3');
    };

    yield 'UserType1de' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType1', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'de-DE');
        $userTypeTranslation->setName(name: 'Bürger');
        $userTypeTranslation->setSlug(slug: 'burger');
    };
})();
