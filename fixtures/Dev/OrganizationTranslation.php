<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Organization\OrganizationTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'organization1Fr' => static function (PlatformFixtures $fixtures): Generator {
        $organizationTranslation = new OrganizationTranslation();

        yield $organizationTranslation;
        $organizationTranslation->setLocale(locale: 'fr-FR');
        $organizationTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'organization1', class: TranslatableInterface::class));
        $organizationTranslation->setTitle(title: 'Communauté de commune de Parthenay');
        $organizationTranslation->setBody(body: 'Parthenay est une commune du Centre-Ouest de la France située dans le département des Deux-Sèvres, dont elle est l\'une des deux sous-préfectures, en région Nouvelle-Aquitaine');
    };

    yield 'organization2Fr' => static function (PlatformFixtures $fixtures): Generator {
        $organizationTranslation = new OrganizationTranslation();

        yield $organizationTranslation;
        $organizationTranslation->setLocale(locale: 'fr-FR');
        $organizationTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'organization2', class: TranslatableInterface::class));
        $organizationTranslation->setTitle(title: 'GIEC');
        $organizationTranslation->setBody(body: 'Le Groupe d’experts intergouvernemental sur l’évolution du climat (GIEC) a été créé en 1988 en vue de fournir des évaluations détaillées de l’état des connaissances scientifiques, techniques et socio-économiques sur les changements climatiques, leurs causes, leurs répercussions potentielles et les stratégies de parade.');
    };

    yield 'organization2En' => static function (PlatformFixtures $fixtures): Generator {
        $organizationTranslation = new OrganizationTranslation();

        yield $organizationTranslation;
        $organizationTranslation->setLocale(locale: 'en-EN');
        $organizationTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'organization2', class: TranslatableInterface::class));
        $organizationTranslation->setTitle(title: 'IPCC');
        $organizationTranslation->setBody(body: 'The Intergovernmental Panel on Climate Change (IPCC) was established in 1988 to provide comprehensive assessments of the state of scientific, technical and socio-economic knowledge about climate change, its causes, potential impacts and response strategies.');
    };

    yield 'organizationWithoutMemberEn' => static function (PlatformFixtures $fixtures): Generator {
        $organizationTranslation = new OrganizationTranslation();

        yield $organizationTranslation;
        $organizationTranslation->setLocale(locale: 'en-EN');
        $organizationTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'organizationWithoutMembers', class: TranslatableInterface::class));
        $organizationTranslation->setTitle(title: 'Organization without members');
        $organizationTranslation->setBody(body: 'There is no members here');
    };

    yield 'organizationWithoutMemberFr' => static function (PlatformFixtures $fixtures): Generator {
        $organizationTranslation = new OrganizationTranslation();

        yield $organizationTranslation;
        $organizationTranslation->setLocale(locale: 'fr-FR');
        $organizationTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'organizationWithoutMembers', class: TranslatableInterface::class));
        $organizationTranslation->setTitle(title: 'Organisation sans members');
        $organizationTranslation->setBody(body: 'Il n\'y a pas de membres ici');
    };
})();
