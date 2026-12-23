<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Status;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'proposalBP1' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP1');
        $proposal->setTitle(title: 'Construction d\'un centre culturel polyvalent ouvert à toutes les générations proposant des ateliers artistiques, des spectacles et des expositions tout au long de l\'année');
        $proposal->setBody(body: 'Nous proposons l\'installation d\'abris vélos sécurisés et couverts dans tous les équipements publics de la ville pour encourager l\'usage du vélo et protéger les deux-roues contre le vol et les intempéries.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Capitole, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 1 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP2' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP2');
        $proposal->setTitle(title: 'Air pur dans nos rues');
        $proposal->setBody(body: 'Cette proposition vise à renforcer la cohésion sociale dans notre commune en créant des espaces de rencontre intergénérationnels où les jeunes et les seniors peuvent échanger, s\'entraider et partager leurs expériences de vie.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allée de Bellefontaine, 31100 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 2 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP3' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP3');
        $proposal->setTitle(title: 'Pour un quartier sans voiture le dimanche matin');
        $proposal->setBody(body: 'Notre proposition vise à créer un fonds d\'urgence municipal pour aider les habitants victimes de sinistres domestiques à se reloger rapidement et à remplacer les biens essentiels perdus lors d\'un incendie.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allée de Bellefontaine, 31100 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 3 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP4' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP4');
        $proposal->setTitle(title: 'Des arbres partout');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Peyrolières, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 4 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP5' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP5');
        $proposal->setTitle(title: 'Zéro déchet');
        $proposal->setBody(body: 'Nous proposons l\'organisation de courses solidaires mensuelles pour les personnes âgées ou à mobilité réduite qui ne peuvent pas faire leurs courses seules, assurées par des bénévoles de la commune.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Saint-Rome, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 5 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP6' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP6');
        $proposal->setTitle(title: 'Potager collectif sur le toit de la mairie');
        $proposal->setBody(body: 'La pollution lumineuse nuit à la santé et à la biodiversité nocturne. Nous proposons d\'équiper l\'éclairage public de minuteries et de détecteurs de mouvement pour réduire la consommation et les nuisances lumineuses.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Peyrolières, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 6 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP7' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP7');
        $proposal->setTitle(title: 'Installation de nichoirs à oiseaux sur tous les bâtiments publics de la ville');
        $proposal->setBody(body: 'La biodiversité en ville est menacée par l\'urbanisation croissante. Nous proposons la création d\'un réseau de corridors écologiques reliant les parcs et espaces verts, permettant à la faune et à la flore de se développer librement.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Fer à Cheval, 31500 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 7 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP8' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP8');
        $proposal->setTitle(title: 'Programme de végétalisation des façades');
        $proposal->setBody(body: 'Nous proposons d\'organiser des échanges de savoirs entre habitants sous forme d\'une université populaire gratuite et ouverte à tous, avec des cours animés par des bénévoles experts dans leur domaine.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Émile Cartailhac, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 8 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP9' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP9');
        $proposal->setTitle(title: 'Installation de panneaux solaires photovoltaïques sur l\'ensemble des bâtiments communaux afin de produire de l\'énergie renouvelable et réduire la facture énergétique');
        $proposal->setBody(body: 'Nous souhaitons aménager un cheminement piéton sécurisé et agréable entre la gare et le centre-ville pour faciliter les déplacements des voyageurs et inciter à abandonner la voiture pour les courtes distances.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Saint-Rome, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 9 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP10' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP10');
        $proposal->setTitle(title: 'Rampe d\'accès pour personnes à mobilité réduite sur les trottoirs principaux');
        $proposal->setBody(body: 'Nous proposons la mise en place d\'un système de navette gratuite entre les quartiers périphériques et le centre-ville les soirs de week-end pour permettre à tous de profiter de l\'offre culturelle et festive.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Peyrolières, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 10 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP11' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP11');
        $proposal->setTitle(title: 'Installation de ruches urbaines sur les toits');
        $proposal->setBody(body: 'Notre proposition vise à créer un programme de don de repas entre voisins permettant aux personnes qui cuisinent en grande quantité de partager leurs plats avec des personnes isolées ou dans le besoin.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Boulevard de la Marquette, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 11 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP12' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP12');
        $proposal->setTitle(title: 'Mise en place d\'une navette électrique gratuite');
        $proposal->setBody(body: 'Nous demandons la création d\'une ligne téléphonique d\'écoute et d\'orientation pour les habitants en situation de détresse financière, afin de les mettre en contact avec les services d\'aide disponibles.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Capitole, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 12 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP13' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP13');
        $proposal->setTitle(title: 'Création d\'une épicerie solidaire gérée par les habitants du quartier');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de la Pomme, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 13 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP14' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP14');
        $proposal->setTitle(title: 'Terrasse végétalisée sur le parking municipal du centre-ville');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue des Lois, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 14 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP15' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP15');
        $proposal->setTitle(title: 'Développement d\'un programme d\'agriculture urbaine sur les toits et les espaces délaissés pour produire des légumes locaux et sensibiliser à une alimentation durable');
        $proposal->setBody(body: 'La délinquance dans certains quartiers est liée à un manque de perspectives pour les jeunes. Nous proposons un programme d\'activités culturelles et sportives gratuites pendant les vacances scolaires.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place de la Trinité, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 15 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP16' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP16');
        $proposal->setTitle(title: 'Jardins ouverts');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Capitole, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 16 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP17' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP17');
        $proposal->setTitle(title: 'Mise en place d\'un service de médiation sociale et culturelle itinérant pour aller à la rencontre des habitants isolés et faciliter leur accès aux services publics de proximité');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Saint-Étienne, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 17 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP18' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP18');
        $proposal->setTitle(title: 'Programme de plantation massive d\'arbres à feuilles caduques le long des axes routiers pour réduire les îlots de chaleur urbains et améliorer significativement le cadre de vie');
        $proposal->setBody(body: 'Nous proposons la création d\'un lieu de mémoire dédié à l\'histoire ouvrière et populaire de notre ville pour valoriser le patrimoine immatériel local et transmettre cette mémoire aux jeunes générations.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de la Concorde, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 18 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP19' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP19');
        $proposal->setTitle(title: 'Nuit calme garantie');
        $proposal->setBody(body: 'Les accidents de vélo sont trop fréquents dans notre ville. Nous proposons la mise en place d\'une signalétique dédiée aux cyclistes, de pistes séparées et de cours de vélo gratuits pour les adultes débutants.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue Jean Rieux, 31500 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 19 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP20' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP20');
        $proposal->setTitle(title: 'Moins de béton');
        $proposal->setBody(body: 'La gestion de l\'eau dans notre ville est perfectible. Nous proposons l\'installation de systèmes de récupération des eaux pluviales sur tous les bâtiments publics pour irriguer les espaces verts de façon durable.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Peyrolières, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 20 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP21' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP21');
        $proposal->setTitle(title: 'Création d\'un jardin partagé dans le quartier nord');
        $proposal->setBody(body: 'Nous proposons la création d\'un centre de ressources pour les aidants familiaux, offrant information, soutien psychologique et solutions de répit pour les personnes qui s\'occupent d\'un proche dépendant.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de la Pomme, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 21 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP22' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP22');
        $proposal->setTitle(title: 'Nature');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Olivier, 31300 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 22 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP23' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP23');
        $proposal->setTitle(title: 'Mur d\'expression artistique libre et gratuit');
        $proposal->setBody(body: 'Notre proposition consiste à créer des jardins partagés sur les terrains municipaux inoccupés pour permettre aux habitants sans jardin de cultiver des légumes et de tisser des liens avec leurs voisins.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Salin, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 23 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP24' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP24');
        $proposal->setTitle(title: 'Manger bio à l\'école');
        $proposal->setBody(body: 'La santé mentale est un enjeu majeur souvent négligé par les politiques publiques. Cette proposition prévoit la création d\'un espace d\'écoute et de soutien psychologique gratuit et accessible à tous les habitants de la commune.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Bayard, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 24 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP25' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP25');
        $proposal->setTitle(title: 'Mise en place d\'un programme d\'éducation à l\'environnement dans toutes les écoles primaires de la ville avec des sorties nature et des ateliers pratiques hebdomadaires');
        $proposal->setBody(body: 'Face à la hausse des températures estivales, notre ville manque cruellement d\'îlots de fraîcheur. Nous proposons l\'installation de brumisateurs et la plantation massive d\'arbres sur les places et artères principales.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Émile Cartailhac, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 25 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP26' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP26');
        $proposal->setTitle(title: 'Rénovation de l\'aire de jeux pour enfants');
        $proposal->setBody(body: 'Nous proposons la mise en place d\'un service de livraison à domicile pour les personnes âgées ou handicapées qui ne peuvent pas se déplacer facilement jusqu\'aux commerces et services de proximité.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Jeanne d\'Arc, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 26 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP27' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP27');
        $proposal->setTitle(title: 'Création d\'un réseau de récupération des eaux de pluie pour arroser les espaces verts publics et réduire la consommation d\'eau potable de la commune');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue du Taur, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 27 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP28' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP28');
        $proposal->setTitle(title: 'Récupération des eaux de pluie sur les marchés');
        $proposal->setBody(body: 'Les personnes âgées de notre commune souffrent d\'un isolement croissant. Nous proposons la création d\'un café associatif intergénérationnel où seniors et jeunes se retrouvent autour d\'activités communes et d\'échanges de savoirs.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue Jean Rieux, 31500 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 28 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP29' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP29');
        $proposal->setTitle(title: 'Carte interactive des ressources et services disponibles dans le quartier');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allées Jean Jaurès, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 29 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP30' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP30');
        $proposal->setTitle(title: 'Culture');
        $proposal->setBody(body: 'Notre proposition vise à développer les toitures végétalisées sur les bâtiments publics et à inciter les propriétaires privés à faire de même grâce à des aides financières et un accompagnement technique.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue d\'Alsace-Lorraine, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 30 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP31' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP31');
        $proposal->setTitle(title: 'Solidarité');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place de la Trinité, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 31 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP32' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP32');
        $proposal->setTitle(title: 'Aide aux jeunes en insertion professionnelle');
        $proposal->setBody(body: 'Nous demandons la mise en place d\'un service de garde d\'animaux solidaire pour permettre aux personnes hospitalisées ou en situation d\'urgence de confier temporairement leurs animaux de compagnie.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de Metz, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 32 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP33' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP33');
        $proposal->setTitle(title: 'Système d\'alerte inondation en temps réel pour les riverains');
        $proposal->setBody(body: 'Les aires de jeux pour enfants de notre quartier sont vétustes et dangereuses. Nous demandons leur rénovation complète avec des équipements inclusifs permettant à tous les enfants, y compris handicapés, de jouer ensemble.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de Metz, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 33 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP34' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP34');
        $proposal->setTitle(title: 'Une piscine naturelle en plein air');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Jeanne d\'Arc, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 34 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP35' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP35');
        $proposal->setTitle(title: 'Silence s\'il vous plaît');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de Metz, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 35 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP36' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP36');
        $proposal->setTitle(title: 'Créer une piste cyclable sur le boulevard principal');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de la Concorde, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 36 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP37' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP37');
        $proposal->setTitle(title: 'Création d\'un itinéraire patrimoine historique');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allée de Bellefontaine, 31100 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 37 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP38' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP38');
        $proposal->setTitle(title: 'Arbres');
        $proposal->setBody(body: 'Nous proposons la mise en place d\'un service public de partage de vélos adaptés pour les personnes handicapées, permettant à tous de se déplacer librement et de profiter des espaces verts de la ville.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Olivier, 31300 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 38 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP39' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP39');
        $proposal->setTitle(title: 'Lien');
        $proposal->setBody(body: 'Les déchets plastiques souillent nos rues et nos espaces naturels de façon alarmante. Notre proposition vise à mettre en place un système de collecte innovant avec des points de dépôt sécurisés et une campagne de sensibilisation.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Chemin de Lapujade, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 39 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP40' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP40');
        $proposal->setTitle(title: 'Fontaines');
        $proposal->setBody(body: 'Nous proposons d\'installer des tables de pique-nique et des barbecues collectifs dans les espaces verts municipaux pour permettre aux familles de profiter de leur ville et de se retrouver en plein air.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Jeanne d\'Arc, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 40 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP41' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP41');
        $proposal->setTitle(title: 'Création d\'un espace coworking de quartier');
        $proposal->setBody(body: 'Notre proposition vise à créer un réseau de points de collecte de dons alimentaires dans les commerces du quartier pour alimenter une banque alimentaire locale et lutter contre le gaspillage alimentaire.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Olivier, 31300 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 41 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP42' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP42');
        $proposal->setTitle(title: 'Création d\'un réseau de points d\'eau potable gratuits et accessibles dans tous les espaces publics pour lutter contre la déshydratation lors des vagues de chaleur estivales');
        $proposal->setBody(body: 'Notre proposition vise à créer un programme de soutien scolaire gratuit dans les écoles du quartier, animé par des bénévoles retraités, pour aider les enfants en difficulté et réduire les inégalités éducatives.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue Jean Rieux, 31500 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 42 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP43' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP43');
        $proposal->setTitle(title: 'Développement d\'un réseau de bibliothèques de rue et de boîtes à livres pour promouvoir la lecture et le partage de la culture dans tous les quartiers de la ville');
        $proposal->setBody(body: 'Nous proposons d\'aménager des espaces de travail nomade gratuits dans les bibliothèques et centres culturels de la ville pour les télétravailleurs et les étudiants qui manquent d\'espace chez eux.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue des Amidonniers, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 43 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP44' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP44');
        $proposal->setTitle(title: 'Un skatepark digne de ce nom enfin');
        $proposal->setBody(body: 'Notre proposition consiste à organiser des marchés de producteurs locaux dans chaque quartier de la ville, une fois par semaine, pour encourager l\'alimentation locale et soutenir les agriculteurs du territoire.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Gabriel Péri, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 44 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP45' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP45');
        $proposal->setTitle(title: 'Ensemble c\'est mieux');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue des Minimes, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 45 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP46' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP46');
        $proposal->setTitle(title: 'Bornes de recharge pour vélos électriques dans les équipements publics');
        $proposal->setBody(body: 'Nous proposons de créer un programme d\'adoption de parcelles de nature urbaine permettant aux habitants de prendre soin d\'un espace vert public en échange d\'une reconnaissance officielle de la ville.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Boulevard de la Marquette, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 46 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP47' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP47');
        $proposal->setTitle(title: 'Mise en place de toilettes publiques supplémentaires');
        $proposal->setBody(body: 'Notre proposition vise à améliorer la gestion des déchets verts en créant des sites de compostage collectif dans les parcs et jardins publics, avec formation des habitants à leur utilisation correcte.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Capitole, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 47 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP48' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP48');
        $proposal->setTitle(title: 'Cours de premiers secours ouverts à tous les habitants gratuitement');
        $proposal->setBody(body: 'Notre proposition porte sur la création d\'un réseau de points relais pour faciliter la livraison des colis à domicile et réduire les trajets inutiles des livreurs dans les quartiers résidentiels.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allées Jean Jaurès, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 48 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP49' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP49');
        $proposal->setTitle(title: 'Paix');
        $proposal->setBody(body: 'Nous proposons la mise en place d\'un service de médiation de voisinage gratuit et accessible pour aider les habitants à résoudre leurs conflits à l\'amiable et améliorer la qualité de vie dans les immeubles.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allées Jean Jaurès, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 49 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP50' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP50');
        $proposal->setTitle(title: 'Fontaine à eau réfrigérée et filtrée sur la place du marché');
        $proposal->setBody(body: 'La qualité de l\'air dans notre ville dépasse régulièrement les seuils réglementaires. Nous proposons l\'installation d\'un réseau de capteurs de qualité de l\'air et la mise en place de mesures correctives immédiates.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Chemin de Lapujade, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 50 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP51' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP51');
        $proposal->setTitle(title: 'Ombrage');
        $proposal->setBody(body: 'Le sport est bon pour la santé mais les équipements sportifs de notre ville sont vieillissants et insuffisants. Notre projet prévoit la construction d\'une nouvelle salle omnisports accessible à tous les habitants avec des horaires adaptés.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Bayard, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 51 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP52' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP52');
        $proposal->setTitle(title: 'Des classes vertes pour toutes les écoles');
        $proposal->setBody(body: 'La traversée de certaines grandes artères est dangereuse pour les piétons. Nous proposons l\'installation de passages piétons supplémentaires et l\'allongement des temps de feux verts pour les traversées.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Salin, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 52 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP53' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP53');
        $proposal->setTitle(title: 'Réduction de la vitesse aux abords des écoles');
        $proposal->setBody(body: 'Notre proposition consiste à développer un programme de formation numérique gratuit pour les seniors afin de les aider à utiliser les services en ligne et à rester connectés avec leurs proches.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Quai de la Daurade, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 53 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP54' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP54');
        $proposal->setTitle(title: 'Eau propre en ville');
        $proposal->setBody(body: 'Notre proposition vise à développer l\'économie circulaire locale en créant un réseau de ressourceries où les habitants peuvent déposer, emprunter et échanger des objets du quotidien gratuitement ou à faible coût.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Bayard, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 54 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP55' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP55');
        $proposal->setTitle(title: 'Réhabilitation de la salle des fêtes du quartier');
        $proposal->setBody(body: 'Il est essentiel de réduire les nuisances sonores liées à la circulation automobile dense en centre-ville. Nous proposons l\'installation de revêtements phoniques et la création de zones à faibles émissions sonores.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue des Minimes, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 55 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP56' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP56');
        $proposal->setTitle(title: 'Réhabilitation et mise aux normes de l\'ensemble des équipements sportifs de plein air pour les rendre accessibles aux personnes en situation de handicap moteur ou sensoriel');
        $proposal->setBody(body: 'Notre proposition consiste à créer un programme de mentorat entre les habitants expérimentés et les jeunes en recherche d\'emploi pour faciliter leur insertion professionnelle et renforcer la solidarité locale.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allées Jean Jaurès, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 56 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP57' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP57');
        $proposal->setTitle(title: 'Carrefour sécurisé devant l\'école primaire');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Chemin de Lapujade, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 57 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP58' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP58');
        $proposal->setTitle(title: 'Bibliothèque de rue en libre accès permanent');
        $proposal->setBody(body: 'Notre proposition consiste à créer un programme d\'art public participatif permettant aux habitants de contribuer à l\'embellissement de leur quartier par des fresques murales, des sculptures et des installations.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Wilson, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 58 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP59' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP59');
        $proposal->setTitle(title: 'Propreté urbaine');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue du Taur, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 59 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP60' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP60');
        $proposal->setTitle(title: 'Bancs publics supplémentaires');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Boulevard de Strasbourg, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 60 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP61' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP61');
        $proposal->setTitle(title: 'Réhabilitation complète et transformation de l\'ancienne friche industrielle en parc urbain inclusif accessible à tous avec des espaces de jeux, de repos et de culture');
        $proposal->setBody(body: 'Notre proposition consiste à mettre en place un programme de remplacement progressif des véhicules municipaux par des véhicules électriques ou à hydrogène pour réduire les émissions de gaz à effet de serre.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Quai de la Daurade, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 61 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP62' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP62');
        $proposal->setTitle(title: 'Vélos');
        $proposal->setBody(body: 'Face aux défis du changement climatique, il devient urgent d\'agir localement. Notre proposition consiste à installer des panneaux solaires sur les bâtiments municipaux afin de réduire notre empreinte carbone collective.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allée de Bellefontaine, 31100 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 62 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP63' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP63');
        $proposal->setTitle(title: 'Mise en place d\'un composteur collectif de quartier');
        $proposal->setBody(body: 'La qualité de l\'eau potable est une préoccupation légitime et partagée par de nombreux habitants. Notre proposition vise à installer des fontaines à eau réfrigérée sur les principales places publiques de la ville.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allées Jean Jaurès, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 63 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP64' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP64');
        $proposal->setTitle(title: 'Végétalisation des parkings du centre-ville');
        $proposal->setBody(body: 'Notre marché hebdomadaire est un lieu de vie essentiel mais il manque d\'infrastructures adaptées. Nous proposons sa rénovation complète avec des équipements modernes, des sanitaires accessibles et une meilleure gestion des déchets.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue d\'Alsace-Lorraine, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 64 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP65' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP65');
        $proposal->setTitle(title: 'Lumière');
        $proposal->setBody(body: 'Notre proposition consiste à installer des panneaux d\'affichage numérique dans les principales places publiques pour informer les habitants en temps réel des événements locaux et des informations pratiques.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allées Jean Jaurès, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 65 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP66' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP66');
        $proposal->setTitle(title: 'Mise en place d\'un réseau de repair cafés où les habitants peuvent venir réparer leurs objets du quotidien gratuitement avec l\'aide de bénévoles qualifiés et passionnés');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue des États-Unis, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 66 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP67' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP67');
        $proposal->setTitle(title: 'Amélioration de la signalétique pour les piétons');
        $proposal->setBody(body: 'Notre proposition vise à créer une maison du projet participatif permanente où les habitants peuvent venir proposer, débattre et suivre l\'avancement des projets citoyens financés par la commune.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de la Pomme, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 67 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP68' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP68');
        $proposal->setTitle(title: 'Atelier réparation vélo gratuit chaque samedi');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de la Concorde, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 68 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP69' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP69');
        $proposal->setTitle(title: 'Création d\'une maison de santé pluridisciplinaire avec médecins généralistes, spécialistes et professionnels paramédicaux pour améliorer l\'accès aux soins de proximité');
        $proposal->setBody(body: 'Notre proposition vise à installer des panneaux solaires acoustiques le long des voies ferrées traversant la ville pour produire de l\'électricité renouvelable tout en réduisant les nuisances sonores.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Bayard, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 69 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP70' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP70');
        $proposal->setTitle(title: 'Aménagement de corridors écologiques entre les espaces verts de la ville pour favoriser la biodiversité urbaine et le passage de la faune sauvage en milieu urbain dense');
        $proposal->setBody(body: 'Notre proposition consiste à installer des distributeurs de protections hygiéniques gratuites dans tous les établissements scolaires et les équipements publics pour lutter contre la précarité menstruelle.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allée de Bellefontaine, 31100 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 70 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP71' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP71');
        $proposal->setTitle(title: 'Plus de vélos !');
        $proposal->setBody(body: 'Nous demandons la création d\'un sentier nature balisé traversant les espaces verts de la ville pour permettre aux promeneurs de découvrir la faune et la flore locales grâce à des panneaux pédagogiques.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place de la Trinité, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 71 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP72' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP72');
        $proposal->setTitle(title: 'Réaménagement de la place du marché');
        $proposal->setBody(body: 'Nous proposons la mise en place d\'ateliers de cuisine collective dans les centres sociaux du quartier pour permettre aux habitants de cuisiner ensemble, partager leurs recettes et créer du lien social.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Émile Cartailhac, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 72 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP73' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP73');
        $proposal->setTitle(title: 'Création d\'un dispositif d\'aide à la rénovation énergétique des logements anciens pour les ménages modestes afin de réduire leurs factures et améliorer leur confort thermique');
        $proposal->setBody(body: 'Notre proposition consiste à mettre en place des horaires décalés dans les équipements sportifs municipaux pour permettre aux travailleurs en horaires atypiques de pratiquer une activité physique régulière.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue de Muret, 31300 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 73 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP74' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP74');
        $proposal->setTitle(title: 'Reforestation de la colline du quartier nord');
        $proposal->setBody(body: 'Notre proposition vise à créer une application mobile citoyenne permettant aux habitants de signaler les problèmes de voirie, de propreté et de sécurité et de suivre le traitement de leurs signalements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Wilson, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 74 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP75' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP75');
        $proposal->setTitle(title: 'Trottoirs accessibles');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue Jean Rieux, 31500 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 75 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP76' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP76');
        $proposal->setTitle(title: 'Aménagement d\'une zone de rencontre entre piétons, cyclistes et automobilistes pour favoriser la cohabitation douce et apaisée dans le cœur de ville');
        $proposal->setBody(body: 'Les personnes à mobilité réduite rencontrent de nombreux obstacles dans nos rues. Nous proposons un audit complet de l\'accessibilité de la voirie et la mise en conformité systématique des points noirs identifiés.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue des Minimes, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 76 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP77' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP77');
        $proposal->setTitle(title: 'Installation d\'un système de compostage collectif à grande échelle avec points de dépôt dans chaque quartier et redistribution du compost aux jardins communautaires locaux');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Saint-Rome, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 77 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP78' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP78');
        $proposal->setTitle(title: 'Subvention pour les associations sportives locales');
        $proposal->setBody(body: 'Notre proposition vise à améliorer la propreté des espaces publics en installant des poubelles supplémentaires et en organisant des collectes citoyennes mensuelles dans chaque quartier de la ville.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Salin, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 78 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP79' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP79');
        $proposal->setTitle(title: 'Rue conviviale');
        $proposal->setBody(body: 'La création d\'une ferme urbaine participative permettrait de produire des légumes frais localement, de sensibiliser les habitants à l\'agriculture durable et de créer du lien social dans le quartier tout au long de l\'année.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue d\'Alsace-Lorraine, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 79 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP80' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP80');
        $proposal->setTitle(title: 'Programme de covoiturage scolaire organisé entre les familles du quartier');
        $proposal->setBody(body: 'Les jeunes de notre quartier manquent d\'espaces de socialisation adaptés à leurs besoins. Nous proposons la création d\'une maison des jeunes ouverte tous les soirs avec des activités culturelles et sportives diversifiées.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue des Lois, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 80 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP81' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP81');
        $proposal->setTitle(title: 'Journée mensuelle sans voiture dans le centre historique de la commune');
        $proposal->setBody(body: 'Les transports en commun de notre ville sont insuffisants, notamment pour les habitants des quartiers périphériques. Nous proposons la création d\'une nouvelle ligne de bus reliant le centre-ville aux zones résidentielles éloignées.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Fer à Cheval, 31500 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 81 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP82' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP82');
        $proposal->setTitle(title: 'Piétonnisation du centre historique de la ville');
        $proposal->setBody(body: 'Nous proposons l\'organisation de journées portes ouvertes dans tous les équipements publics de la ville pour permettre aux habitants de découvrir les services disponibles et rencontrer les agents municipaux.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue d\'Alsace-Lorraine, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 82 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP83' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP83');
        $proposal->setTitle(title: 'Création d\'un parcours sportif inclusif et accessible dans le parc municipal avec des équipements adaptés à tous les niveaux et toutes les capacités physiques des usagers');
        $proposal->setBody(body: 'Nous demandons la création d\'un fonds municipal d\'aide à la rénovation énergétique pour permettre aux propriétaires modestes de financer l\'isolation de leur logement et réduire leur consommation d\'énergie.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de la Concorde, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 83 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP84' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP84');
        $proposal->setTitle(title: 'Refuges pour insectes dans chaque square');
        $proposal->setBody(body: 'Notre quartier souffre d\'un manque criant d\'espaces verts. Il serait souhaitable d\'implanter des arbres et des plantes le long des rues principales pour améliorer la qualité de l\'air et offrir de l\'ombre aux habitants pendant les canicules estivales.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue des Minimes, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 84 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP85' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP85');
        $proposal->setTitle(title: 'Création d\'un verger urbain participatif sur le terrain municipal inutilisé');
        $proposal->setBody(body: 'Notre proposition vise à créer un observatoire citoyen de l\'environnement urbain pour mesurer et publier régulièrement des indicateurs de qualité de vie et interpeller les élus sur les points d\'amélioration.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue des États-Unis, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 85 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP86' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP86');
        $proposal->setTitle(title: 'Mise en place d\'une plateforme numérique participative pour permettre aux habitants de signaler les problèmes de voirie et de suivre leur traitement en temps réel');
        $proposal->setBody(body: 'Notre proposition consiste à créer un programme de résidences d\'artistes dans les quartiers populaires pour favoriser la création culturelle locale et l\'appropriation des espaces publics par les habitants.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue des Amidonniers, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 86 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP87' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP87');
        $proposal->setTitle(title: 'Bacs à compost dans chaque résidence et immeuble collectif');
        $proposal->setBody(body: 'L\'accès à la culture doit être un droit pour tous sans exception. Nous proposons la création d\'une médiathèque de quartier ouverte le soir et le week-end, avec une offre diversifiée incluant livres, films et ateliers créatifs.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Bayard, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 87 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP88' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP88');
        $proposal->setTitle(title: 'Programme de soutien aux petits commerces locaux via des aides à l\'installation et une campagne de communication pour encourager l\'achat local et la relocalisation économique');
        $proposal->setBody(body: 'La précarité alimentaire touche de nombreuses familles dans notre commune. Nous proposons la création d\'une épicerie solidaire proposant des produits de qualité à prix réduits pour les personnes en difficulté financière.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de la Pomme, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 88 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP89' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP89');
        $proposal->setTitle(title: 'Éclairage solaire intelligent pour les allées piétonnes des parcs');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Allée de Bellefontaine, 31100 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 89 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP90' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP90');
        $proposal->setTitle(title: 'Mise en place d\'un bus de nuit le week-end');
        $proposal->setBody(body: 'Notre proposition porte sur la création d\'un label de qualité pour les commerces de proximité qui s\'engagent dans une démarche éco-responsable, avec une communication valorisante auprès des habitants.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place Olivier, 31300 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 90 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP91' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP91');
        $proposal->setTitle(title: 'Améliorer l\'éclairage dans les parcs municipaux');
        $proposal->setBody(body: 'Notre proposition consiste à créer un réseau de pistes cyclables sécurisées et continues pour encourager l\'usage du vélo au quotidien, réduire la pollution et améliorer la santé des habitants de façon durable.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue de Muret, 31300 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 91 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP92' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP92');
        $proposal->setTitle(title: 'Un parc pour tous');
        $proposal->setBody(body: 'Notre proposition porte sur la création d\'un jardin thérapeutique au sein de l\'hôpital local, accessible aux patients, aux soignants et aux familles pour favoriser le bien-être et accélérer la guérison.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue Saint-Rome, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 92 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP93' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP93');
        $proposal->setTitle(title: 'Sport pour tous');
        $proposal->setBody(body: 'La végétalisation des murs et toitures des bâtiments publics permettrait de réduire les îlots de chaleur, améliorer l\'isolation thermique et offrir un cadre de vie plus agréable à tous les habitants.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Boulevard de la Marquette, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 93 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP94' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP94');
        $proposal->setTitle(title: 'Installer des panneaux solaires sur les toits des écoles');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Chemin de Lapujade, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 94 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP95' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP95');
        $proposal->setTitle(title: 'Ville apaisée');
        $proposal->setBody(body: 'Nous proposons d\'installer des bornes interactives d\'information touristique et citoyenne dans les principaux points de passage de la ville pour mieux orienter les habitants et les visiteurs.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue des Amidonniers, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 95 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP96' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP96');
        $proposal->setTitle(title: 'Mobilité douce');
        $proposal->setBody(body: 'Notre proposition vise à créer un programme de sciences participatives permettant aux habitants de contribuer à la connaissance de la biodiversité locale en observant et signalant les espèces animales et végétales.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Place du Fer à Cheval, 31500 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 96 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP97' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP97');
        $proposal->setTitle(title: 'Rénovation de la fresque murale historique du gymnase municipal');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue des Minimes, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 97 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP98' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP98');
        $proposal->setTitle(title: 'Eau gratuite');
        $proposal->setBody(body: 'Nous demandons la mise en place d\'une signalétique bilingue dans les équipements publics de la ville pour faciliter l\'accès aux services des habitants non francophones et favoriser leur intégration.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Rue de la Pomme, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 98 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP99' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP99');
        $proposal->setTitle(title: 'Rénovation des trottoirs dégradés');
        $proposal->setBody(body: 'Notre quartier manque d\'équipements sportifs en plein air. Nous proposons l\'installation d\'un parcours de fitness extérieur avec des agrès adaptés à tous les âges et toutes les conditions physiques.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Quai de la Daurade, 31000 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 99 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposalBP100' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalBP100');
        $proposal->setTitle(title: 'Des douches publiques gratuites pour tous');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformBP', class: ProposalForm::class));
        $proposal->setAddress(address: '[{"formatted_address":"Avenue des États-Unis, 31200 Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"ROOFTOP"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["street_address"]}]');
        $publishedAt = (new DateTime(datetime: '2024-02-01 00:00:00'))->modify(modifier: '+ 100 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'qaPetitionNoSignature' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionNoSignature');
        $proposal->setTitle(title: 'Pétition sans signature');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 1 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'qaPetitionInProgress' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionInProgress');
        $proposal->setTitle(title: 'Accélérer la rénovation énergétique des logements');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 2 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'qaPetitionAlmostReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionAlmostReached');
        $proposal->setTitle(title: 'Pétition proche du seuil (compteur à six chiffres)');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 3 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'qaPetitionThresholdReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionThresholdReached');
        $proposal->setTitle(title: 'Pétition au seuil, délai en cours');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 4 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'qaPetitionThresholdExceeded' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionThresholdExceeded');
        $proposal->setTitle(title: 'Pétition au-delà du seuil, délai en cours');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 5 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'qaPetitionDeadlineReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionDeadlineReached');
        $proposal->setTitle(title: 'Pétition au seuil atteint, délai écoulé');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionClosed', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 1 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'qaPetitionArchived' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionArchived');
        $proposal->setTitle(title: 'Pétition archivée, seuil non atteint');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionClosed', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 2 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setIsArchived(isArchived: true);
    };

    yield 'qaPetitionDeadlineNotArchivedYet' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionDeadlineNotArchivedYet');
        $proposal->setTitle(title: 'Pétition sous le seuil, délai écoulé');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionClosed', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 3 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'qaPetitionArchivedNoStatus' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionArchivedNoStatus');
        $proposal->setTitle(title: 'Pétition archivée sans statut');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCreateurProjet', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 4 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setIsArchived(isArchived: true);
    };

    yield 'qaPetitionArchivedLongStatus' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionArchivedLongStatus');
        $proposal->setTitle(title: 'Pétition archivée avec un statut long');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'qaStatusPetitionClosed', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 5 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setIsArchived(isArchived: true);
    };

    yield 'qaPetitionClosedStepReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionClosedStepReached');
        $proposal->setTitle(title: 'Pétition d\'une étape terminée, seuil atteint');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userOrgaMax', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionClosed', class: ProposalForm::class));
        $publishedAt = (new DateTime(datetime: '2024-02-01 10:00:00'))->modify(modifier: '+ 1 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'qaPetitionClosedStepNotReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'qaPetitionClosedStepNotReached');
        $proposal->setTitle(title: 'Pétition d\'une étape terminée, seuil non atteint');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userCollectivite', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'qaProposalFormPetitionClosed', class: ProposalForm::class));
        $publishedAt = (new DateTime(datetime: '2024-02-01 10:00:00'))->modify(modifier: '+ 2 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };
})();
