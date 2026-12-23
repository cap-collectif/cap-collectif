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
    };

    yield 'UserType2fr' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType2', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Organisation à but lucratif');
    };

    yield 'UserType3fr' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType3', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Organisation à but non lucratif');
    };

    yield 'UserType4fr' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType4', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Institution');
    };

    yield 'UserType5fr' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType5', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Militant·e');
    };

    yield 'UserType1en' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType1', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Citizen');
    };

    yield 'UserType2en' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType2', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Business');
    };

    yield 'UserType3en' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType3', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Nonprofit organisation');
    };

    yield 'UserType4en' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType4', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Institution');
    };

    yield 'UserType5en' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType5', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Activist');
    };

    yield 'UserType1de' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserType1', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'de-DE');
        $userTypeTranslation->setName(name: 'Bürger');
    };

    yield 'UserTypeEmalingFR' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserTypeEmaling', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'fr-FR');
        $userTypeTranslation->setName(name: 'Manipulateur d\'emails');
    };

    yield 'UserTypeEmalingEN' => static function (PlatformFixtures $fixtures): Generator {
        $userTypeTranslation = new UserTypeTranslation();

        yield $userTypeTranslation;
        $userTypeTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'UserTypeEmaling', class: TranslatableInterface::class));
        $userTypeTranslation->setLocale(locale: 'en-GB');
        $userTypeTranslation->setName(name: 'Email processor');
    };
})();
