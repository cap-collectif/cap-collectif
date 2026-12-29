<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Locale;

return (static function (): Generator {
    yield 'locale_francais' => static function (PlatformFixtures $fixtures): Generator {
        $locale = new Locale(code: 'fr-FR', traductionKey: 'french');

        yield $locale;
        $locale->setId(id: 'locale-fr-FR');
        $locale->enable();
        $locale->publish();
        $locale->setDefault();
    };

    yield 'locale_anglais' => static function (PlatformFixtures $fixtures): Generator {
        $locale = new Locale(code: 'en-GB', traductionKey: 'english');

        yield $locale;
        $locale->setId(id: 'locale-en-GB');
        $locale->enable();
        $locale->publish();
    };

    yield 'locale_allemand' => static function (PlatformFixtures $fixtures): Generator {
        $locale = new Locale(code: 'de-DE', traductionKey: 'deutsch');

        yield $locale;
        $locale->setId(id: 'locale-de-DE');
    };

    yield 'locale_espagnol' => static function (PlatformFixtures $fixtures): Generator {
        $locale = new Locale(code: 'es-ES', traductionKey: 'spanish');

        yield $locale;
        $locale->setId(id: 'locale-es-ES');
    };

    yield 'locale_neerlandais' => static function (PlatformFixtures $fixtures): Generator {
        $locale = new Locale(code: 'nl-NL', traductionKey: 'dutchman');

        yield $locale;
        $locale->setId(id: 'locale-nl-NL');
    };

    yield 'locale_suedois' => static function (PlatformFixtures $fixtures): Generator {
        $locale = new Locale(code: 'sv-SE', traductionKey: 'swedish');

        yield $locale;
        $locale->setId(id: 'locale-sv-SE');
    };

    yield 'locale_basque' => static function (PlatformFixtures $fixtures): Generator {
        $locale = new Locale(code: 'eu-EU', traductionKey: 'basque');

        yield $locale;
        $locale->setId(id: 'locale-eu-EU');
    };

    yield 'locale_gascon' => static function (PlatformFixtures $fixtures): Generator {
        $locale = new Locale(code: 'oc-OC', traductionKey: 'gascon');

        yield $locale;
        $locale->setId(id: 'locale-oc-OC');
    };

    yield 'locale_recette' => static function (PlatformFixtures $fixtures): Generator {
        $locale = new Locale(code: 'ur-IN', traductionKey: 'recette');

        yield $locale;
        $locale->setId(id: 'locale-ur-IN');
    };
})();
