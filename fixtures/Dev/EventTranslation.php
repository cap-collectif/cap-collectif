<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\EventTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    yield 'event1_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event1_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event1', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'Event with registrations');
        $eventTranslation->setBody(body: '<i>L’exactitude des informations ci-dessous relève uniquement de la responsabilité de l’organisateur de l’évènement“</i> <h2>Objet</h2> exprimer et échanger sur les réformes qui vous semblent nécessaires <h2>Public attendu</h2> Cet événement est ouvert au public dans la limite de 30 participants, sans inscription. Pour participer, rendez-vous à l’heure dite et au lieu indiqué.');
    };

    yield 'event2_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event2_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event2', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'PHPTourDuFuture');
        $eventTranslation->setBody(body: '2 jours de conférences, de rencontres et d\'échanges autour de PHP et son écosystème. Rejoignez la communauté, les experts PHP et les sociétés qui font vivre notre langage ! Pro. Et Open-Source. Communautés PHP. Dédié Au Langage.');
        $eventTranslation->setLink(link: 'http://www.phptour2014.fr');
    };

    yield 'event3_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event3_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event3', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'GrenobleWeb2015');
        $eventTranslation->setBody(body: 'Paris Web est un événement annuel de deux jours de conférences et un jour d\'ateliers consacré au développement web. L\'événement a généralement lieu fin septembre, début octobre, à Paris ou dans sa proche banlieue depuis 2006 et organisé par l\'association à but non lucratif Paris-Web.');
    };

    yield 'event4_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event4_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event4', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'SymfonyLive Paris');
        $eventTranslation->setBody(body: 'Rendez-vous les 29 et 30 mars pour l\'évènement SymfonyLive Paris 2018, évènement Symfony 100% francophone.');
        $eventTranslation->setLink(link: 'http://www.symfonyLive2015.fr');
    };

    yield 'event5_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event5_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event5', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'ParisWeb2014');
        $eventTranslation->setBody(body: 'Paris Web, la conférence francophone des gens qui font un web accessible et de qualité.');
        $eventTranslation->setLink(link: 'http://www.parisweb2014.fr');
    };

    yield 'event6_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event6_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event6', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'Event without registrations');
        $eventTranslation->setBody(body: 'Le Hellfest, également appelé Hellfest Summer Open Air, est un festival de musique français spécialisé dans les musiques extrêmes, annuellement organisé au mois de juin à Clisson en Loire-Atlantique. Sa forte fréquentation le fait figurer parmi les plus importants festivals de musique français.');
        $eventTranslation->setLink(link: 'https://www.hellfest.fr/');
    };

    yield 'event7_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event7_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event7', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'Event 7');
        $eventTranslation->setBody(body: 'So boring');
    };

    yield 'event8_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event8_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event8', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'Le droit de suite');
        $eventTranslation->setBody(body: 'Faire participer c’est bien ! Recréer durablement de la confiance sur votre territoire, c’est mieux ! Comment organiser le retour aux participants une fois qu’ils ont apporté leur contribution ? Du mail de remerciement (une politesse élémentaire qui n’est finalement pas si fréquente en pratique) aux comités citoyens de suivi et d’évaluation, nous dresserons un panorama des pratiques existantes et nous interrogerons sur les moyens de les encourager voire les systématiser.');
    };

    yield 'event9_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event9_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event9', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'Quelle complémentarité entre numérique et présentiel ?');
        $eventTranslation->setBody(body: 'Numérique et présentiel sont complémentaires de l’affirmation à la pratique, quelle articulation pertinente mettre en place ? Toute personne qui a assisté à un colloque récemment a forcément entendu la phrase magique “numérique et présentiel sont complémentaires” derrière l’unanimisme, il s’agit de réfléchir concrètement à la bonne articulation en prenant le meilleur des deux, en étant lucide sur ce que l’un et l’autre ne savent pas faire, le tout en réfléchissant à la meilleure allocation possible des ressources et des moyens. Nous reviendrons en détail sur 3 cas d’usages possibles , qui nous paraissent les plus pertinents :les ateliers de cadrage en amont pour structurer la consultation en ligne,les ateliers-relais pendant la consultation pour toucher les publics dits éloignés,les ateliers délibératifs à l’issue de la consultation en ligne pour approfondir les points clivants ou idées nouvelles.');
    };

    yield 'event10_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event10_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event10', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'Remobiliser ses collaborateurs par l’intelligence collective mode d’emploi');
        $eventTranslation->setBody(body: 'Comment favoriser le retour des équipes dans de bonnes conditions ? Comment adapter l\'organisation du travail à une nouvelle réalité ?  Comment re-créer l\’engagement autour du projet et de la mission de l’entreprise ? Comment tirer les enseignements des mois de confinement pour identifier les forces et faiblesses de son organisation ? Face à autant d’inconnues, dans un contexte inédit où nul expert ne peut prétendre détenir la vérité, la réponse ne peut être que collective. Depuis 2014, à Cap Collectif, nous accompagnons les entreprises dans la construction de leurs démarches d’intelligence collective afin de faire émerger les meilleures solutions à des problématiques données et  développer la confiance et l’engagement au sein des organisations. Au travers de ce webinar, nous souhaitons partager avec vous notre méthodologie de sortie de crise par le collectif capable de répondre aux enjeux actuels.');
    };

    yield 'event11_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'event11_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event11', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'ParisWeb2016');
        $eventTranslation->setBody(body: 'It\'s time to learn CSS, noob.');
        $eventTranslation->setLink(link: 'http://www.parisweb2014.fr');
    };

    yield 'event12_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'evenementPresentSansDateDeFin_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event12', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'EvenementPresentSansDateDeFin');
        $eventTranslation->setBody(body: 'Oh yeah');
        $eventTranslation->setLink(link: 'http://www.lavie.fr');
    };

    yield 'event13_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'evenementPasseSansDateDeFin_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event13', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'evenementPasseSansDateDeFin');
        $eventTranslation->setBody(body: 'hey hey');
        $eventTranslation->setLink(link: 'http://www.lavie.fr');
    };

    yield 'event14_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'evenementFutureSansDateDeFin_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event14', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'evenementFutureSansDateDeFin');
        $eventTranslation->setBody(body: 'I am in the future, but none knows when I will end…');
        $eventTranslation->setLink(link: 'http://www.lavie.fr');
    };

    yield 'event15_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventCreateByAUserReviewAwaiting_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event15', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'event Create By user with review in awaiting');
        $eventTranslation->setBody(body: 'User 5 is my author');
        $eventTranslation->setLink(link: 'http://www.lavie.fr');
    };

    yield 'event16_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventCreateByAUserReviewApproved_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event16', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'event Create By user with review approved');
        $eventTranslation->setBody(body: 'User 5 is my author');
        $eventTranslation->setLink(link: 'http://www.lavie.fr');
    };

    yield 'event17_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventCreateByAUserReviewRefused_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event17', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'event Create By user with review refused');
        $eventTranslation->setBody(body: 'User 5 is my author');
        $eventTranslation->setLink(link: 'http://www.lavie.fr');
    };

    yield 'event18_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventDeleted_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event18', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'eventDeleted');
        $eventTranslation->setSlug(slug: 'event-deleted');
        $eventTranslation->setBody(body: 'deleted event');
    };

    yield 'event19_en' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventCreateByUserReviewApprovedEn_en');
        $eventTranslation->setLocale(locale: 'en-GB');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event19', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'event created By english user with review approved');
        $eventTranslation->setBody(body: 'I drink tea');
    };

    yield 'event20_en' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventCreateByAUserReviewRefusedEn_en');
        $eventTranslation->setLocale(locale: 'en-GB');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event20', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'event created By english user with review refused');
        $eventTranslation->setBody(body: 'My tailor is rich');
    };

    yield 'event21_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'cosmopoliteEvent_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event21', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'evenement cosmopolite');
        $eventTranslation->setSlug(slug: 'evenement-cosmopolite');
        $eventTranslation->setBody(body: 'va donc, cosmopolite');
    };

    yield 'event21_en' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'cosmopoliteEvent_en');
        $eventTranslation->setLocale(locale: 'en-GB');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event21', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'cosmopolite event');
        $eventTranslation->setBody(body: 'go then, cosmopolite');
    };

    yield 'event22_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventReviewRefusedWithoutComment_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event22', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'evenement refusé, sans commentaire');
        $eventTranslation->setBody(body: 'je suis refusé sans commentaire');
    };

    yield 'event23_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventCreateByUserReviewApprovedEn_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event19', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'evenement créer par un utilisateur anglais avec review approved');
        $eventTranslation->setBody(body: 'Boir une café');
    };

    yield 'event24_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventCreateByAUserReviewRefusedEn_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'event20', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'evenement créer par un utilisateur anglais avec review refused');
        $eventTranslation->setBody(body: 'En text en français');
    };

    yield 'eventWithOwner_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventWithOwner_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'eventWithOwner', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'Evenement owned par un owner');
        $eventTranslation->setBody(body: 'Event body');
    };

    yield 'eventParthenay_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventParthenay_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'eventParthenay', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'Parthenay party');
        $eventTranslation->setBody(body: 'La grosse teuf de Parthenay');
    };

    yield 'eventOrganizationDeleted_fr' => static function (PlatformFixtures $fixtures): Generator {
        $eventTranslation = new EventTranslation();

        yield $eventTranslation;
        $eventTranslation->setId(id: 'eventOrganizationDeleted_fr');
        $eventTranslation->setLocale(locale: 'fr-FR');
        $eventTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'eventOrganizationDeleted', class: TranslatableInterface::class));
        $eventTranslation->setTitle(title: 'Event orga supprimé');
        $eventTranslation->setBody(body: 'Je suis supprimé :(');
    };
})();
