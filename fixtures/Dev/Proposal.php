<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalStatistics;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Theme;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'proposal1' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user2', class: User::class));
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user3', class: User::class));
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->addEvaluer(group: $fixtures->getReference(name: 'group1', class: Group::class));
        $proposal->setId(id: 'proposal1');
        $proposal->setTitle(title: 'Ravalement de la façade de la bibliothèque municipale');
        $proposal->setBody(body: 'Insert Long Text here');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district1', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory2', class: ProposalCategory::class));
        $proposal->setAddress(address: '[{"address_components":[{"long_name":"10","short_name":"10","types":["street_number"]},{"long_name":"Cours des Alliés","short_name":"Cours des Alliés","types":["route"]},{"long_name":"Rennes","short_name":"Rennes","types":["locality","political"]},{"long_name":"Ille-et-Vilaine","short_name":"Ille-et-Vilaine","types":["administrative_area_level_2","political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"35000","short_name":"35000","types":["postal_code"]}],"formatted_address":"10 Cours des Alliés, 35000 Rennes, France","geometry":{"location":{"lat":48.1051781,"lng":-1.6744521},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":48.1065270802915,"lng":-1.673103119708498},"southwest":{"lat":48.1038291197085,"lng":-1.675801080291502}}},"place_id":"ChIJ59pcgLXfDkgR8WJ9mp5A204","types":["establishment","library","point_of_interest"]}]');
        $proposal->setReference(reference: 1);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 09:08:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:00:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setModerationToken(token: 'proposalToken1');
        $proposal->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
        $proposal->setEmailToken(emailToken: 'fakeEmailToken1');
    };

    yield 'deletedProposal1' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user2', class: User::class));
        $proposal->addEvaluer(group: $fixtures->getReference(name: 'group1', class: Group::class));
        $proposal->setId(id: 'deletedProposal1');
        $proposal->setTitle(title: 'Hélas j\'étais trop violent pour être en ligne');
        $proposal->setBody(body: 'Insert Long Text here');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district1', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setDeletedAt(deletedAt: new DateTime(datetime: '2018-01-01'));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory2', class: ProposalCategory::class));
        $proposal->setAddress(address: '[{"address_components":[{"long_name":"10","short_name":"10","types":["street_number"]},{"long_name":"Cours des Alliés","short_name":"Cours des Alliés","types":["route"]},{"long_name":"Rennes","short_name":"Rennes","types":["locality","political"]},{"long_name":"Ille-et-Vilaine","short_name":"Ille-et-Vilaine","types":["administrative_area_level_2","political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"35000","short_name":"35000","types":["postal_code"]}],"formatted_address":"10 Cours des Alliés, 35000 Rennes, France","geometry":{"location":{"lat":48.1051781,"lng":-1.6744521},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":48.1065270802915,"lng":-1.673103119708498},"southwest":{"lat":48.1038291197085,"lng":-1.675801080291502}}},"place_id":"ChIJ59pcgLXfDkgR8WJ9mp5A204","types":["establishment","library","point_of_interest"]}]');
        $proposal->setReference(reference: 666);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:01:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:01:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:01:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal2' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user504', class: User::class));
        $proposal->addEvaluer(group: $fixtures->getReference(name: 'group1', class: Group::class));
        $proposal->addEvaluer(group: $fixtures->getReference(name: 'group7', class: Group::class));
        $proposal->setId(id: 'proposal2');
        $proposal->setTitle(title: 'Rénovation du gymnase');
        $proposal->setBody(body: '<p>On va en faire un beau gymnase, promis :)</p>');
        $proposal->setRating(rating: 4);
        $proposal->setAnnotation(annotation: 'Lancer l\'appel d\'offre');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district2', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status2', class: Status::class));
        $proposal->setUpdateAuthor(updateAuthor: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory1', class: ProposalCategory::class));
        $proposal->setAddress(address: '[{"address_components":[{"long_name":"263","short_name":"263","types":["street_number"]},{"long_name":"Avenue Général Leclerc","short_name":"Avenue Général Leclerc","types":["route"]},{"long_name":"Rennes","short_name":"Rennes","types":["locality","political"]},{"long_name":"Ille-et-Vilaine","short_name":"Ille-et-Vilaine","types":["administrative_area_level_2","political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"35700","short_name":"35700","types":["postal_code"]}],"formatted_address":"263 Avenue Général Leclerc, 35700 Rennes, France","geometry":{"location":{"lat":48.11910899999999,"lng":-1.6447289},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":48.1204579802915,"lng":-1.643379919708498},"southwest":{"lat":48.1177600197085,"lng":-1.646077880291502}}},"place_id":"ChIJv1LUaPDeDkgRETcBpBBwDpc","types":["establishment","gym","health","point_of_interest"]}]');
        $proposal->setReference(reference: 2);
        $proposal->setMedia(media: $fixtures->getReference(name: 'gymnase', class: Media::class));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:03:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:03:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:03:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal3' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal3');
        $proposal->setTitle(title: 'Installation de bancs sur la place de la mairie');
        $proposal->setSummary(summary: 'Un beau résumé');
        $proposal->setBody(body: 'Insert Long Text here');
        $proposal->setRating(rating: 3);
        $proposal->setAnnotation(annotation: 'Vérifier les normes de sécurité');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district4', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory2', class: ProposalCategory::class));
        $proposal->setAddress(address: '[{"address_components":[{"long_name":"Place de la Mairie","short_name":"Place de la Mairie","types":["route"]},{"long_name":"Rennes","short_name":"Rennes","types":["locality","political"]},{"long_name":"Ille-et-Vilaine","short_name":"Ille-et-Vilaine","types":["administrative_area_level_2","political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"35000","short_name":"35000","types":["postal_code"]}],"formatted_address":"Place de la Mairie, 35000 Rennes, France","geometry":{"bounds":{"northeast":{"lat":48.1117581,"lng":-1.6785747},"southwest":{"lat":48.1109686,"lng":-1.6792841}},"location":{"lat":48.1113828,"lng":-1.6792624},"location_type":"GEOMETRIC_CENTER","viewport":{"northeast":{"lat":48.1127123302915,"lng":-1.677580419708498},"southwest":{"lat":48.1100143697085,"lng":-1.680278380291502}}},"partial_match":true,"place_id":"ChIJe-lPbDTeDkgR6WnOjk_3Lgk","types":["route"]}]');
        $proposal->setReference(reference: 3);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:04:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:04:00'));
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:04:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal4' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal4');
        $proposal->setTitle(title: 'Plantation de tulipes dans les jardinière du parking de l\'église avec un titre très long pour tester la césure');
        $proposal->setBody(body: 'Insert Long Text here');
        $proposal->setRating(rating: 1);
        $proposal->setAnnotation(annotation: 'Renvoyer l\'idée à l\'église');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user7', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district2', class: ProposalDistrict::class));
        $proposal->setAddress(address: '[{"address_components":[{"long_name":"45","short_name":"45","types":["street_number"]},{"long_name":"Rue de Brest","short_name":"Rue de Brest","types":["route"]},{"long_name":"Rennes","short_name":"Rennes","types":["locality","political"]},{"long_name":"Ille-et-Vilaine","short_name":"Ille-et-Vilaine","types":["administrative_area_level_2","political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"35000","short_name":"35000","types":["postal_code"]}],"formatted_address":"45 Rue de Brest, 35000 Rennes, France","geometry":{"location":{"lat":48.1133495,"lng":-1.6984153},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":48.11469848029149,"lng":-1.697066319708498},"southwest":{"lat":48.1120005197085,"lng":-1.699764280291502}}},"place_id":"ChIJ1wi1uoPgDkgREYKb8YA-iqY","types":["church","establishment","place_of_worship","point_of_interest"]}]');
        $proposal->setReference(reference: 4);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:04:19');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:04:19'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal5' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal5');
        $proposal->setTitle(title: 'Proposition à la corbeille (visible)');
        $proposal->setBody(body: 'Insert Long Text here');
        $proposal->setTrashedStatus(status: 'visible');
        $proposal->setRating(rating: 1);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user7', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme4', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status3', class: Status::class));
        $proposal->setTrashedReason(trashedReason: 'Pub');
        $proposal->setReference(reference: 5);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:05:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:05:00'));
        $proposal->setTrashedAt(trashedAt: new DateTime(datetime: '2017-02-01 00:05:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal6' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal6');
        $proposal->setTitle(title: 'Proposition à la corbeille (invisible)');
        $proposal->setTrashedStatus(status: 'invisible');
        $proposal->setTrashedReason(trashedReason: 'Raciste');
        $proposal->setBody(body: 'Insert Long Text here');
        $proposal->setRating(rating: 3);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setReference(reference: 6);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:06:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:06:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:06:00'));
        $proposal->setTrashedAt(trashedAt: new DateTime(datetime: '2017-02-01 00:06:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal7' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal7');
        $proposal->setTitle(title: 'Proposition très chère');
        $proposal->setBody(body: 'Insert Long Text here');
        $proposal->setRating(rating: 3);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform3', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setEstimation(estimation: 2999999);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory3', class: ProposalCategory::class));
        $proposal->setReference(reference: 1);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:07:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:07:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:08:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal8' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal8');
        $proposal->setTitle(title: 'Proposition pas chère');
        $proposal->setBody(body: 'Insert Long Text here');
        $proposal->setRating(rating: 3);
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user2', class: User::class));
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user3', class: User::class));
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform3', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setEstimation(estimation: 100);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory3', class: ProposalCategory::class));
        $proposal->setReference(reference: 2);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:10:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:11:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:10:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal9' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal9');
        $proposal->setTitle(title: 'Proposition gratuite');
        $proposal->setBody(body: 'TODO');
        $proposal->setRating(rating: 3);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform3', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory4', class: ProposalCategory::class));
        $proposal->setReference(reference: 3);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:00:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal10' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal10');
        $proposal->setTitle(title: 'Proposition pas encore votable');
        $proposal->setBody(body: '<p>TODO</p>');
        $proposal->setRating(rating: 3);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setEstimation(estimation: 100);
        $proposal->setReference(reference: 7);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:07:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:07:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:07:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal11' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal11');
        $proposal->setTitle(title: 'Proposition plus votable');
        $proposal->setSlug(slug: 'proposition-plus-votable');
        $proposal->setBody(body: 'TODO');
        $proposal->setRating(rating: 3);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setEstimation(estimation: 100);
        $proposal->setReference(reference: 8);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:08:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:08:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:08:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal12' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal12');
        $proposal->setTitle(title: 'Proposition plus votable');
        $proposal->setSlug(slug: 'proposition-plus-votable-1');
        $proposal->setBody(body: 'TODO');
        $proposal->setRating(rating: 3);
        $proposal->addLiker(liker: $fixtures->getReference(name: 'user504', class: User::class));
        $proposal->addEvaluer(group: $fixtures->getReference(name: 'group1', class: Group::class));
        $proposal->setAnnotation(annotation: 'Lancer l\'appel d\'offre');
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory1', class: ProposalCategory::class));
        $proposal->setAddress(address: '[{"address_components":[{"long_name":"263","short_name":"263","types":["street_number"]},{"long_name":"Avenue Général Leclerc","short_name":"Avenue Général Leclerc","types":["route"]},{"long_name":"Rennes","short_name":"Rennes","types":["locality","political"]},{"long_name":"Ille-et-Vilaine","short_name":"Ille-et-Vilaine","types":["administrative_area_level_2","political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"35700","short_name":"35700","types":["postal_code"]}],"formatted_address":"263 Avenue Général Leclerc, 35700 Rennes, France","geometry":{"location":{"lat":48.11910899999999,"lng":-1.6447289},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":48.1204579802915,"lng":-1.643379919708498},"southwest":{"lat":48.1177600197085,"lng":-1.646077880291502}}},"place_id":"ChIJv1LUaPDeDkgRETcBpBBwDpc","types":["establishment","gym","health","point_of_interest"]}]');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform4', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status7', class: Status::class));
        $proposal->setEstimation(estimation: 100);
        $proposal->setReference(reference: 1);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 09:40:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:00:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal13' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal13');
        $proposal->setTitle(title: 'Proposition plus votable 2');
        $proposal->setSlug(slug: 'proposition-plus-votable-2');
        $proposal->setBody(body: 'TODO');
        $proposal->setRating(rating: 3);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform4', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setEstimation(estimation: 100);
        $proposal->setReference(reference: 2);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 09:50:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:00:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal14' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal14');
        $proposal->setTitle(title: 'Mon super projet');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform5', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status1', class: Status::class));
        $proposal->setEstimation(estimation: 100);
        $proposal->setReference(reference: 1);
        $publishedAt = new DateTime(datetime: '2017-02-01 14:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 14:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 14:00:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal15' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal15');
        $proposal->setTitle(title: 'Proposition 15');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform6', class: ProposalForm::class));
        $proposal->setReference(reference: 1);
        $publishedAt = new DateTime(datetime: '2017-02-01 15:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 15:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 15:00:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal16' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal16');
        $proposal->setTitle(title: 'Proposition 16');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform6', class: ProposalForm::class));
        $proposal->setReference(reference: 2);
        $publishedAt = new DateTime(datetime: '2017-02-01 16:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 16:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 16:00:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal17' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal17');
        $proposal->setTitle(title: 'Proposition 17');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform7', class: ProposalForm::class));
        $proposal->setReference(reference: 1);
        $publishedAt = new DateTime(datetime: '2017-02-01 17:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 17:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 17:00:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal18' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal18');
        $proposal->setTitle(title: 'Proposition 18');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform7', class: ProposalForm::class));
        $proposal->setReference(reference: 2);
        $publishedAt = new DateTime(datetime: '2017-02-01 18:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 18:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 18:00:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal19' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal19');
        $proposal->setTitle(title: 'Proposition brouillon 1');
        $proposal->setBody(body: 'TODO');
        $proposal->setDraft(draft: true);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setReference(reference: 9);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:10:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:10:00'));
    };

    yield 'proposal20' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal20');
        $proposal->setTitle(title: 'Proposition brouillon 2');
        $proposal->setBody(body: 'TODO');
        $proposal->setDraft(draft: true);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setReference(reference: 10);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 20:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 20:00:00'));
    };

    yield 'proposal21' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal21');
        $proposal->setTitle(title: 'Proposition brouillon 3');
        $proposal->setBody(body: 'TODO');
        $proposal->setDraft(draft: true);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setReference(reference: 11);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:12:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:12:00'));
    };

    yield 'proposal22' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal22');
        $proposal->setTitle(title: 'Proposition vraiment intéressante');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVote', class: ProposalForm::class));
        $proposal->setReference(reference: 666);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 22:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 22:00:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 22:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal23' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal23');
        $proposal->setTitle(title: 'Proposition très intéressante');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVote', class: ProposalForm::class));
        $proposal->setReference(reference: 667);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 23:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 23:00:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 23:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal24' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal24');
        $proposal->setTitle(title: 'Proposition 1');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVoteClassement', class: ProposalForm::class));
        $proposal->setReference(reference: 1);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:02:40'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:02:40'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:02:40');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal25' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal25');
        $proposal->setTitle(title: 'Proposition 2');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVoteClassement', class: ProposalForm::class));
        $proposal->setReference(reference: 2);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:02:50'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:02:50'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:02:50');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal26' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal26');
        $proposal->setTitle(title: 'Proposition 3');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVoteClassement', class: ProposalForm::class));
        $proposal->setReference(reference: 3);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:26:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:26:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:26:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal27' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal27');
        $proposal->setTitle(title: 'Operation génétique pour avoir la force');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform9', class: ProposalForm::class));
        $proposal->setReference(reference: 10);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:27:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:27:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:27:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal28' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal28');
        $proposal->setTitle(title: 'Transfusion de midi-chloriens');
        $proposal->setBody(body: 'TODO');
        $proposal->setDraft(draft: true);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform9', class: ProposalForm::class));
        $proposal->setReference(reference: 11);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:28:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:28:00'));
    };

    yield 'proposal29' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal29');
        $proposal->setTitle(title: 'Annuler les prochains Star-Wars');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform9', class: ProposalForm::class));
        $proposal->setReference(reference: 666);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:29:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:29:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:29:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal30' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal30');
        $proposal->setTitle(title: 'Trouver un anti dote à la force');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform9', class: ProposalForm::class));
        $proposal->setReference(reference: 667);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:30:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:30:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:30:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal31' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal31');
        $proposal->setTitle(title: 'Minus et Cortex');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform10', class: ProposalForm::class));
        $proposal->setReference(reference: 42);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:31:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:31:00'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:31:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal32' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal32');
        $proposal->setTitle(title: 'Les chats');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform10', class: ProposalForm::class));
        $proposal->setReference(reference: 44);
        $createdAt = new DateTime(datetime: '2017-02-01 00:32:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposal32bis' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal32bis');
        $proposal->setTitle(title: 'Les chats ne devraient pas avoir le même titire');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform10', class: ProposalForm::class));
        $proposal->setReference(reference: 57);
        $createdAt = new DateTime(datetime: '2020-11-28 00:00:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposal33' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal33');
        $proposal->setTitle(title: 'Batman');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform10', class: ProposalForm::class));
        $proposal->setReference(reference: 43);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:33:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:33:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:33:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal34' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal34');
        $proposal->setTitle(title: 'Quel type de bière ?');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform11', class: ProposalForm::class));
        $proposal->setReference(reference: 45);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:34:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:34:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:34:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal35' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal35');
        $proposal->setTitle(title: 'Proposition 35 non publiée');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district2', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status2', class: Status::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory1', class: ProposalCategory::class));
        $proposal->setAddress(address: '[{"address_components":[{"long_name":"263","short_name":"263","types":["street_number"]},{"long_name":"Avenue Général Leclerc","short_name":"Avenue Général Leclerc","types":["route"]},{"long_name":"Rennes","short_name":"Rennes","types":["locality","political"]},{"long_name":"Ille-et-Vilaine","short_name":"Ille-et-Vilaine","types":["administrative_area_level_2","political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"35700","short_name":"35700","types":["postal_code"]}],"formatted_address":"263 Avenue Général Leclerc, 35700 Rennes, France","geometry":{"location":{"lat":48.11910899999999,"lng":-1.6447289},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":48.1204579802915,"lng":-1.643379919708498},"southwest":{"lat":48.1177600197085,"lng":-1.646077880291502}}},"place_id":"ChIJv1LUaPDeDkgRETcBpBBwDpc","types":["establishment","gym","health","point_of_interest"]}]');
        $proposal->setReference(reference: 35);
        $createdAt = new DateTime(datetime: '2017-02-01 00:15:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:15:00'));
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposal36' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal36');
        $proposal->setTitle(title: 'Proposition non publiée à temps');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform2', class: ProposalForm::class));
        $createdAt = (new DateTime(datetime: '2018-11-03'));
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory1', class: ProposalCategory::class));
        $proposal->setReference(reference: 36);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposal37' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal37');
        $proposal->setTitle(title: 'Libérons les nains de jardin');
        $proposal->setBody(body: 'TODO');
        $publishedAt = new DateTime(datetime: '2017-02-01 13:37:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform12', class: ProposalForm::class));
        $proposal->setReference(reference: 45);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 13:37:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 13:37:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal38' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal38');
        $proposal->setTitle(title: 'Libérons blanche neige');
        $proposal->setBody(body: 'TODO');
        $publishedAt = new DateTime(datetime: '2017-02-01 13:38:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform12', class: ProposalForm::class));
        $proposal->setReference(reference: 46);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 13:38:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 13:38:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal39' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal39');
        $proposal->setTitle(title: 'Donnons leur un village dédié');
        $proposal->setBody(body: 'TODO');
        $publishedAt = new DateTime(datetime: '2017-02-01 13:39:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform12', class: ProposalForm::class));
        $proposal->setReference(reference: 47);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 13:39:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 13:39:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    foreach (range(start: 40, end: 100) as $i) {
        yield 'proposal' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposal = new Proposal();

            yield $proposal;
            $proposal->setId(id: 'proposal' . $i);
            $proposal->setTitle(title: 'Proposal ' . $i);
            $proposal->setBody(body: 'Contenu ' . $i);
            $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
            $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
            $proposal->setReference(reference: (int) ('1' . $i));
            $publishedAt = (new DateTime(datetime: '2017-02-01 00:21:00'))->modify(modifier: "+ {$i} days");
            $proposal->setPublishedAt(publishedAt: $publishedAt);
            $proposal->setCreatedAt(createdAt: (new DateTime(datetime: '2017-02-01 00:21:00'))->modify(modifier: "+ {$i} days"));
            $proposal->setUpdatedAt(updatedAt: (new DateTime(datetime: '2017-02-01 00:21:00'))->modify(modifier: "+ {$i} days"));
            $proposal->setUndraftAt(undraftAt: $publishedAt);
        };
    }

    yield 'proposal101' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal101');
        $proposal->setSlug(slug: 'proposition-sans-titre');
        $proposal->setTitle(title: 'Proposition sans titre');
        $proposal->setBody(body: 'Je suis une proposition crée en tant que fusion avec mon titre (FR) par défaut');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform15', class: ProposalForm::class));
        $proposal->setReference(reference: 101);
        $publishedAt = new DateTime(datetime: '2017-02-01 10:01:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 10:01:00'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal102' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalDraftWithNotConfirmedAuthor');
        $proposal->setTitle(title: 'Proposition brouillon avec un auteur non confirmé');
        $proposal->setBody(body: 'TODO');
        $proposal->setDraft(draft: true);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district3', class: ProposalDistrict::class));
        $proposal->setReference(reference: 102);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:16:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:16:00'));
    };

    yield 'question1' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'question1');
        $proposal->setTitle(title: 'Comment faire de l\'électricité ?');
        $proposal->setBody(body: 'TODO');
        $publishedAt = new DateTime(datetime: '2017-02-01 00:00:01');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:00:01'));
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:01'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform14', class: ProposalForm::class));
        $proposal->setReference(reference: 48);
        $proposal->setStatus(status: $fixtures->getReference(name: 'status2', class: Status::class));
    };

    yield 'question2' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'question2');
        $proposal->setTitle(title: 'Et chez Youpie c\'est mieux ?');
        $proposal->setBody(body: 'TODO');
        $publishedAt = new DateTime(datetime: '2017-02-01 00:00:02');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:00:02'));
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:00:02'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform14', class: ProposalForm::class));
        $proposal->setReference(reference: 49);
        $proposal->setStatus(status: $fixtures->getReference(name: 'status2', class: Status::class));
    };

    foreach (range(start: 1, end: 50) as $i) {
        yield 'proposalTrashedVisible' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposal = new Proposal();

            yield $proposal;
            $proposal->setId(id: 'proposalTrashedVisible' . $i);
            $proposal->setTitle(title: 'Trashed proposal visible ' . $i);
            $proposal->setBody(body: 'I deserve to be trashed !');
            $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
            $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
            $proposal->setReference(reference: (int) ('667' . $i));
            $proposal->setTrashedStatus(status: 'visible');
            $proposal->setTrashedReason(trashedReason: 'SPAM ' . $i);
            $publishedAt = (new DateTime(datetime: '2017-02-01 00:23:00'))->modify(modifier: "+ {$i} days");
            $proposal->setPublishedAt(publishedAt: $publishedAt);
            $proposal->setCreatedAt(createdAt: (new DateTime(datetime: '2017-02-01 00:23:00'))->modify(modifier: "+ {$i} days"));
            $proposal->setUpdatedAt(updatedAt: (new DateTime(datetime: '2017-02-01 00:23:00'))->modify(modifier: "+ {$i} days"));
            $proposal->setTrashedAt(trashedAt: (new DateTime(datetime: '2017-02-01 00:23:00'))->modify(modifier: "+ {$i} days"));
            $proposal->setUndraftAt(undraftAt: $publishedAt);
        };
    }

    foreach (range(start: 1, end: 50) as $i) {
        yield 'proposalTrashedInvisible' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposal = new Proposal();

            yield $proposal;
            $proposal->setId(id: 'proposalTrashedInvisible' . $i);
            $proposal->setTitle(title: 'Trashed proposal invisible ' . $i);
            $proposal->setBody(body: 'I am not visible because I contains some bad words');
            $publishedAt = (new DateTime(datetime: '2019-03-01 00:23:00'))->modify(modifier: "+ {$i} days");
            $proposal->setPublishedAt(publishedAt: $publishedAt);
            $proposal->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
            $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
            $proposal->setReference(reference: (int) ('666' . $i));
            $proposal->setCreatedAt(createdAt: (new DateTime(datetime: '2019-03-01 00:23:00'))->modify(modifier: "+ {$i} days"));
            $proposal->setUpdatedAt(updatedAt: (new DateTime(datetime: '2019-03-01 00:23:00'))->modify(modifier: "+ {$i} days"));
            $proposal->setTrashedStatus(status: 'invisible');
            $proposal->setTrashedReason(trashedReason: 'Bad words ' . $i);
            $proposal->setTrashedAt(trashedAt: (new DateTime(datetime: '2019-03-01 00:23:00'))->modify(modifier: "+ {$i} days"));
            $proposal->setUndraftAt(undraftAt: $publishedAt);
        };
    }

    yield 'proposal103' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal103');
        $proposal->setTitle(title: 'Test de publication sans accusé de réception');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVote', class: ProposalForm::class));
        $proposal->setReference(reference: 1103);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-02 00:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2018-03-10 00:00:00'));
        $publishedAt = new DateTime(datetime: '2018-03-11 00:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal104' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal104');
        $proposal->setTitle(title: 'Test de publication avec accusé de réception');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setReference(reference: 1104);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2018-04-02 00:00:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2018-04-10 00:00:00'));
        $publishedAt = new DateTime(datetime: '2018-04-11 00:00:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal105' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal105');
        $proposal->setTitle(title: 'Proposition qui va être jetée');
        $proposal->setBody(body: '<p>TODO</p>');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform16', class: ProposalForm::class));
        $proposal->setReference(reference: 1105);
        $publishedAt = new DateTime(datetime: '2019-01-01 00:00:01');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal106' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal106');
        $proposal->setTitle(title: 'Proposition qui est jetée');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform16', class: ProposalForm::class));
        $proposal->setReference(reference: 1106);
        $proposal->setTrashedStatus(status: 'visible');
        $proposal->setTrashedAt(trashedAt: new DateTime(datetime: '2019-01-01 00:00:02'));
        $publishedAt = new DateTime(datetime: '2019-01-01 00:00:02');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal107' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal107');
        $proposal->setTitle(title: 'Proposition n\'est pas jetée');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform16', class: ProposalForm::class));
        $proposal->setReference(reference: 1107);
        $publishedAt = new DateTime(datetime: '2019-01-01 00:00:03');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal108' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->addEvaluer(group: $fixtures->getReference(name: 'group1', class: Group::class));
        $proposal->setId(id: 'proposal108');
        $proposal->setTitle(title: 'Renovation of the gymnasium');
        $proposal->setBody(body: '<p>We will do a grat gymnasium, i swear !</p>');
        $proposal->setRating(rating: 4);
        $proposal->setAuthor(author: $fixtures->getReference(name: 'english_user', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'district2', class: ProposalDistrict::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'status2', class: Status::class));
        $proposal->setUpdateAuthor(updateAuthor: $fixtures->getReference(name: 'english_user', class: User::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory1', class: ProposalCategory::class));
        $proposal->setReference(reference: 12);
        $publishedAt = new DateTime(datetime: '2017-02-01 00:03:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal109' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal109');
        $proposal->setTitle(title: 'Jurer allégeance à Nurgle');
        $proposal->setBody(body: '<p>Je vous propose de me contacter pour rejoindre la secte des adorateurs de Grand Père Nurgle</p>');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformCorona', class: ProposalForm::class));
        $publishedAt = new DateTime(datetime: '2020-03-17 00:03:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryAssigned3', class: ProposalCategory::class));
        $proposal->setStatistics(statistics: $fixtures->getReference(name: 'ps1', class: ProposalStatistics::class));
    };

    foreach (range(start: 110, end: 120) as $i) {
        yield 'proposal' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposal = new Proposal();

            yield $proposal;
            $proposal->setId(id: 'proposal' . $i);
            $proposal->setTitle(title: 'Proposal ' . $i);
            $proposal->setBody(body: 'Qu\'ils approchent ! Il y\'a encore un nain dans la Moria qui respire !');
            $proposal->setAuthor(author: $fixtures->getReference(name: 'user160', class: User::class));
            $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalform17', class: ProposalForm::class));
            $proposal->setReference(reference: (int) ('9' . $i));
            $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-01 00:00:03'));
            $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-01-01 00:00:03'));
            $publishedAt = new DateTime(datetime: '2020-01-01 00:00:03');
            $proposal->setPublishedAt(publishedAt: $publishedAt);
            $proposal->setUndraftAt(undraftAt: $publishedAt);
        };
    }

    yield 'proposalIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf1');
        $proposal->setTitle(title: 'Mon grand projet');
        $proposal->setBody(body: 'Je ne crois pas qu\'il y ai de petit ou de moyen projet.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userKiroule', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 1);
        $publishedAt = new DateTime(datetime: '2020-02-01 00:00:01');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf2');
        $proposal->setTitle(title: 'Mon projet local en tant qu\'entreprise');
        $proposal->setBody(body: 'Plus de frites à la cantine.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 2);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf2', class: ProposalDistrict::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryIdf1', class: ProposalCategory::class));
        $publishedAt = new DateTime(datetime: '2020-02-01 00:00:02');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf3');
        $proposal->setTitle(title: 'Mon projet local en tant qu\'association avec SIRET');
        $proposal->setBody(body: 'Faire une boite à dons.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 3);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryIdf1', class: ProposalCategory::class));
        $publishedAt = new DateTime(datetime: '2020-02-01 00:00:03');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdf4' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf4');
        $proposal->setTitle(title: 'Mon projet local en tant qu\'association avec RNA');
        $proposal->setBody(body: 'Des stationnements à vélo pluriels partout dans la ville !');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 4);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryIdf2', class: ProposalCategory::class));
        $publishedAt = new DateTime(datetime: '2020-02-01 00:00:04');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdf5' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf5');
        $proposal->setTitle(title: 'Mon projet local en tant qu\'association sans SIRET ni RNA');
        $proposal->setBody(body: 'Végétalisons les champs libres !');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 5);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryIdf2', class: ProposalCategory::class));
        $publishedAt = new DateTime(datetime: '2020-02-01 00:00:05');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdf6' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf6');
        $proposal->setTitle(title: 'Mon projet local en tant qu\'organisme public');
        $proposal->setBody(body: 'Préserver la biodiversité ordinaire de nos quartiers…');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 6);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf2', class: ProposalDistrict::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryIdf2', class: ProposalCategory::class));
        $publishedAt = new DateTime(datetime: '2020-02-01 00:00:06');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdf7' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf7');
        $proposal->setTitle(title: 'Mon projet en brouillon');
        $proposal->setBody(body: 'Faire une boite…');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
        $proposal->setDraft(draft: true);
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 7);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryIdf2', class: ProposalCategory::class));
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2020-02-01 00:00:07'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-02-01 00:00:07'));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdfTrashedDraft' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdfTrashedDraft');
        $proposal->setTitle(title: 'Mon projet brouillon mis à la corbeille');
        $proposal->setBody(body: 'Ce brouillon a été mis à la corbeille');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
        $proposal->setDraft(draft: true);
        $proposal->setTrashedStatus(status: 'visible');
        $proposal->setTrashedReason(trashedReason: 'Brouillon supprimé');
        $proposal->setTrashedAt(trashedAt: new DateTime(datetime: '2020-02-01 00:00:11'));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 11);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryIdf2', class: ProposalCategory::class));
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2020-02-01 00:00:10'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-02-01 00:00:10'));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdf8' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf8');
        $proposal->setTitle(title: 'Mon projet qui ne sera pas analysé');
        $proposal->setBody(body: 'Mettre en place Kubernetes.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 8);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryIdf2', class: ProposalCategory::class));
        $publishedAt = new DateTime(datetime: '2020-02-01 00:00:08');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdf9' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf9');
        $proposal->setTitle(title: 'Mon projet mis à la corbeille');
        $proposal->setBody(body: 'Organiser une rétrospective à distance.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 9);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryIdf2', class: ProposalCategory::class));
        $publishedAt = new DateTime(datetime: '2020-02-01 00:00:09');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setTrashedAt(trashedAt: new DateTime(datetime: '2020-02-01 00:00:10'));
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setTrashedStatus(status: 'visible');
        $proposal->setTrashedReason(trashedReason: 'Refusé car on a pas envie.');
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusIdfCollect1', class: Status::class));
    };

    yield 'proposalIdf10' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalIdf10');
        $proposal->setTitle(title: 'Mon autre grand projet');
        $proposal->setBody(body: 'Je ne crois pas qu\'il y ai d\'autres bon ou mauvais projets.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userKiroule', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
        $proposal->setReference(reference: 10);
        $publishedAt = new DateTime(datetime: '2020-02-01 00:00:02');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    foreach (range(start: 120, end: 125) as $i) {
        yield 'assignedProposals' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposal = new Proposal();

            yield $proposal;
            $proposal->setId(id: 'assignedProposals' . $i);
            $proposal->setTitle(title: 'Proposal assigned ' . $i);
            $proposal->setBody(body: 'Proposition avec décision/analyse/avis');
            $proposal->setAuthor(author: $fixtures->getReference(name: 'user160', class: User::class));
            $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformCorona', class: ProposalForm::class));
            $proposal->setReference(reference: (int) ('9' . $i));
            $publishedAt = new DateTime(datetime: '2020-01-01 00:00:10');
            $proposal->setPublishedAt(publishedAt: $publishedAt);
            $proposal->setCreatedAt(createdAt: $publishedAt);
            $proposal->setUpdatedAt(updatedAt: $publishedAt);
            $proposal->setUndraftAt(undraftAt: $publishedAt);
            $proposal->setDistrict(district: $fixtures->getReference(name: 'district1', class: ProposalDistrict::class));
            $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryAssigned1', class: ProposalCategory::class));
        };
    }

    foreach (range(start: 126, end: 129) as $i) {
        yield 'assignedProposals' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposal = new Proposal();

            yield $proposal;
            $proposal->setId(id: 'assignedProposals' . $i);
            $proposal->setTitle(title: 'Proposal assigned ' . $i);
            $proposal->setBody(body: 'Proposition avec décision/analyse/avis');
            $proposal->setAuthor(author: $fixtures->getReference(name: 'user160', class: User::class));
            $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformCorona', class: ProposalForm::class));
            $proposal->setReference(reference: (int) ('9' . $i));
            $publishedAt = new DateTime(datetime: '2020-01-01 00:00:10');
            $proposal->setPublishedAt(publishedAt: $publishedAt);
            $proposal->setCreatedAt(createdAt: $publishedAt);
            $proposal->setUpdatedAt(updatedAt: $publishedAt);
            $proposal->setUndraftAt(undraftAt: $publishedAt);
            $proposal->setDistrict(district: $fixtures->getReference(name: 'district2', class: ProposalDistrict::class));
            $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryAssigned2', class: ProposalCategory::class));
        };
    }

    yield 'proposal130' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal130');
        $proposal->setTitle(title: 'Proposal 130');
        $proposal->setBody(body: 'Et si on gardait le TT à vie ?');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformExport', class: ProposalForm::class));
        $proposal->setReference(reference: 130);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $publishedAt = new DateTime(datetime: '2020-07-01 00:00:10');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryAssigned2', class: ProposalCategory::class));
    };

    yield 'proposal131' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal131');
        $proposal->setTitle(title: 'Proposal 131');
        $proposal->setBody(body: 'Imagine un monde où tout le monde s\'entreaide pour améliorer les exports');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userJpec', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformExport', class: ProposalForm::class));
        $proposal->setReference(reference: 131);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $publishedAt = new DateTime(datetime: '2020-07-01 00:00:10');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryAssigned2', class: ProposalCategory::class));
    };

    yield 'proposal132' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal132');
        $proposal->setTitle(title: 'Proposal 132');
        $proposal->setBody(body: 'Imagine Juan est de bonne humeur aujourd\'hui... Non je déconne. Mais imagine quand même');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userJpec', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformExport', class: ProposalForm::class));
        $proposal->setReference(reference: 132);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf1', class: ProposalDistrict::class));
        $publishedAt = new DateTime(datetime: '2020-07-01 00:00:11');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryAssigned2', class: ProposalCategory::class));
    };

    foreach (range(start: 133, end: 137) as $i) {
        yield 'selectionExportProposals' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposal = new Proposal();

            yield $proposal;
            $proposal->setId(id: 'selectionExportProposals' . $i);
            $proposal->setTitle(title: 'Selection Export Proposal ' . $i);
            $proposal->setBody(body: 'Propositions random');
            $proposal->setAuthor(author: $fixtures->getReference(name: 'user160', class: User::class));
            $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformExport', class: ProposalForm::class));
            $proposal->setReference(reference: (int) ('9' . $i));
            $publishedAt = new DateTime(datetime: '2020-09-01 00:00:10');
            $proposal->setPublishedAt(publishedAt: $publishedAt);
            $proposal->setCreatedAt(createdAt: $publishedAt);
            $proposal->setUpdatedAt(updatedAt: $publishedAt);
            $proposal->setUndraftAt(undraftAt: $publishedAt);
            $proposal->setDistrict(district: $fixtures->getReference(name: 'district1', class: ProposalDistrict::class));
            $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryAssigned1', class: ProposalCategory::class));
        };
    }

    yield 'proposal138' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal138');
        $proposal->setTitle(title: 'Proposition de Jean 1');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVoteClassement', class: ProposalForm::class));
        $proposal->setReference(reference: 4);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:03:40'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:03:40'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:03:40');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal139' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal139');
        $proposal->setTitle(title: 'Proposition de Jean 2');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userJean', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVoteClassement', class: ProposalForm::class));
        $proposal->setReference(reference: 5);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:03:41'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:03:41'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:03:41');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'proposal139bis' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposal139bis');
        $proposal->setTitle(title: 'Proposition de Jean Duplicate 2');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userJeanDuplicates', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormVoteClassement', class: ProposalForm::class));
        $proposal->setReference(reference: 555555);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2017-02-01 00:03:41'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-02-01 00:03:41'));
        $publishedAt = new DateTime(datetime: '2017-02-01 00:03:41');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'lePetitCafe' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'lePetitCafe');
        $proposal->setAddress(address: '[{"address_components": [  {"long_name": "6","short_name": "6","types": [ "street_number" ] },  {"long_name": "Rue Descartes","short_name": "Rue Descartes","types": [ "route" ] },  {"long_name": "Paris","short_name": "Paris","types": [ "locality", "political" ] },  {"long_name": "Département de Paris","short_name": "Département de Paris","types": [ "administrative_area_level_2", "political" ] },  {"long_name": "Île-de-France","short_name": "IDF","types": [ "administrative_area_level_1", "political" ] },  {"long_name": "France","short_name": "FR","types": [ "country", "political" ] },  {"long_name": "75005","short_name": "75005","types": [ "postal_code" ] }],"formatted_address": "6 Rue Descartes, 75005 Paris, France","geometry": {  "bounds": {"northeast": { "lat": 48.847207, "lng": 2.3485302 },"southwest": { "lat": 48.8470684, "lng": 2.3483977 } },  "location": {"lat": 48.8471578,"lng": 2.3484722 },  "location_type": "ROOFTOP",  "viewport": {"northeast": { "lat": 48.8484866802915, "lng": 2.349812930291502 },"southwest": { "lat": 48.8457887197085, "lng": 2.347114969708498 } }},"place_id": "ChIJNYpNEuZx5kcRceTkIv6AC1k","types": [ "premise" ]} ]');
        $proposal->setTitle(title: 'Le petit café');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformCafetier', class: ProposalForm::class));
        $proposal->setReference(reference: 5);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'paris12', class: ProposalDistrict::class));
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2020-11-09 10:15:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-11-09 10:15:00'));
        $publishedAt = new DateTime(datetime: '2020-11-09 10:15:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setMedia(media: $fixtures->getReference(name: 'imageCafetier', class: Media::class));
    };

    yield 'cafeLouise' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'cafeLouise');
        $proposal->setAddress(address: '[{"address_components" : [{"long_name" : "155","short_name" : "155","types" : [ "street_number" ]},{"long_name" : "Boulevard Saint-Germain","short_name" : "Boulevard Saint-Germain","types" : [ "route" ]},{"long_name" : "Paris","short_name" : "Paris","types" : [ "locality", "political" ]},{"long_name" : "Département de Paris","short_name" : "Département de Paris","types" : [ "administrative_area_level_2", "political" ]},{"long_name" : "Île-de-France","short_name" : "IDF","types" : [ "administrative_area_level_1", "political" ]},{"long_name" : "France","short_name" : "FR","types" : [ "country", "political" ]},{"long_name" : "75006","short_name" : "75006","types" : [ "postal_code" ]}],"formatted_address" : "155 Boulevard Saint-Germain, 75006 Paris, France","geometry" : {"location" : {"lat" : 48.8538407,"lng" : 2.3321014},"location_type" : "ROOFTOP","viewport" : {"northeast" : {"lat" : 48.8551896802915,"lng" : 2.333450380291502},"southwest" : {"lat" : 48.8524917197085,"lng" : 2.330752419708498}}},"place_id" : "ChIJq9_ddtdx5kcRRoIJStYdLlA","plus_code" : {"compound_code" : "V83J+GR Paris, France","global_code" : "8FW4V83J+GR"},"types" : [ "street_address" ]}]');
        $proposal->setTitle(title: 'Café Louise');
        $proposal->setDistrict(district: $fixtures->getReference(name: 'paris6', class: ProposalDistrict::class));
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformCafetier', class: ProposalForm::class));
        $proposal->setReference(reference: 6);
        $proposal->setCreatedAt(createdAt: new DateTime(datetime: '2020-11-09 10:30:00'));
        $proposal->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-11-09 10:30:00'));
        $publishedAt = new DateTime(datetime: '2020-11-09 10:30:00');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'propositionPourTestLeDoublon' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'propositionPourTestLeDoublon');
        $proposal->setAddress(address: '[{"address_components" : [{"long_name" : "155","short_name" : "155","types" : [ "street_number" ]},{"long_name" : "Boulevard Saint-Germain","short_name" : "Boulevard Saint-Germain","types" : [ "route" ]},{"long_name" : "Paris","short_name" : "Paris","types" : [ "locality", "political" ]},{"long_name" : "Département de Paris","short_name" : "Département de Paris","types" : [ "administrative_area_level_2", "political" ]},{"long_name" : "Île-de-France","short_name" : "IDF","types" : [ "administrative_area_level_1", "political" ]},{"long_name" : "France","short_name" : "FR","types" : [ "country", "political" ]},{"long_name" : "75006","short_name" : "75006","types" : [ "postal_code" ]}],"formatted_address" : "155 Boulevard Saint-Germain, 75006 Paris, France","geometry" : {"location" : {"lat" : 48.8538407,"lng" : 2.3321014},"location_type" : "ROOFTOP","viewport" : {"northeast" : {"lat" : 48.8551896802915,"lng" : 2.333450380291502},"southwest" : {"lat" : 48.8524917197085,"lng" : 2.330752419708498}}},"place_id" : "ChIJq9_ddtdx5kcRRoIJStYdLlA","plus_code" : {"compound_code" : "V83J+GR Paris, France","global_code" : "8FW4V83J+GR"},"types" : [ "street_address" ]}]');
        $proposal->setTitle(title: 'Proposition pour tester le doublon');
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf3', class: ProposalDistrict::class));
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
        $proposal->setReference(reference: 133);
        $createdAt = new DateTime(datetime: '2021-05-21 10:30:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'propositionAvecDesRs' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'propositionAvecDesRs');
        $proposal->setAddress(address: '[{"address_components" : [{"long_name" : "155","short_name" : "155","types" : [ "street_number" ]},{"long_name" : "Boulevard Saint-Germain","short_name" : "Boulevard Saint-Germain","types" : [ "route" ]},{"long_name" : "Paris","short_name" : "Paris","types" : [ "locality", "political" ]},{"long_name" : "Département de Paris","short_name" : "Département de Paris","types" : [ "administrative_area_level_2", "political" ]},{"long_name" : "Île-de-France","short_name" : "IDF","types" : [ "administrative_area_level_1", "political" ]},{"long_name" : "France","short_name" : "FR","types" : [ "country", "political" ]},{"long_name" : "75006","short_name" : "75006","types" : [ "postal_code" ]}],"formatted_address" : "155 Boulevard Saint-Germain, 75006 Paris, France","geometry" : {"location" : {"lat" : 48.8538407,"lng" : 2.3321014},"location_type" : "ROOFTOP","viewport" : {"northeast" : {"lat" : 48.8551896802915,"lng" : 2.333450380291502},"southwest" : {"lat" : 48.8524917197085,"lng" : 2.330752419708498}}},"place_id" : "ChIJq9_ddtdx5kcRRoIJStYdLlA","plus_code" : {"compound_code" : "V83J+GR Paris, France","global_code" : "8FW4V83J+GR"},"types" : [ "street_address" ]}]');
        $proposal->setTitle(title: 'Proposition avec des réseaux sociaux');
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory2', class: ProposalCategory::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf3', class: ProposalDistrict::class));
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
        $proposal->setReference(reference: 134);
        $createdAt = new DateTime(datetime: '2021-06-02 10:30:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposalByFranceConnectUser' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setAuthor(author: $fixtures->getReference(name: 'userConnectedFranceConnect', class: User::class));
        $proposal->setId(id: 'proposalByFranceConnectUser');
        $proposal->setAddress(address: '[{"address_components" : [{"long_name" : "155","short_name" : "155","types" : [ "street_number" ]},{"long_name" : "Boulevard Saint-Germain","short_name" : "Boulevard Saint-Germain","types" : [ "route" ]},{"long_name" : "Paris","short_name" : "Paris","types" : [ "locality", "political" ]},{"long_name" : "Département de Paris","short_name" : "Département de Paris","types" : [ "administrative_area_level_2", "political" ]},{"long_name" : "Île-de-France","short_name" : "IDF","types" : [ "administrative_area_level_1", "political" ]},{"long_name" : "France","short_name" : "FR","types" : [ "country", "political" ]},{"long_name" : "75006","short_name" : "75006","types" : [ "postal_code" ]}],"formatted_address" : "155 Boulevard Saint-Germain, 75006 Paris, France","geometry" : {"location" : {"lat" : 48.8538407,"lng" : 2.3321014},"location_type" : "ROOFTOP","viewport" : {"northeast" : {"lat" : 48.8551896802915,"lng" : 2.333450380291502},"southwest" : {"lat" : 48.8524917197085,"lng" : 2.330752419708498}}},"place_id" : "ChIJq9_ddtdx5kcRRoIJStYdLlA","plus_code" : {"compound_code" : "V83J+GR Paris, France","global_code" : "8FW4V83J+GR"},"types" : [ "street_address" ]}]');
        $proposal->setTitle(title: 'Proposition par un utilisateur France Connect');
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory2', class: ProposalCategory::class));
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf3', class: ProposalDistrict::class));
        $proposal->setBody(body: 'TODO');
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
        $proposal->setReference(reference: 135);
        $createdAt = new DateTime(datetime: '2021-07-04 10:30:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposalAvecDesRsAAjouter' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalAvecDesRsAAjouter');
        $proposal->setTitle(title: 'Proposition avec réseaux sociaux à ajouter');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormStepClosedIdfBP3', class: ProposalForm::class));
        $createdAt = (new DateTime(datetime: '2021-06-03'));
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory1', class: ProposalCategory::class));
        $proposal->setReference(reference: 136);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposalAvecDesRsAModifier' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalAvecDesRsAModifier');
        $proposal->setTitle(title: 'Proposition avec réseaux sociaux modifiable');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormStepClosedIdfBP3', class: ProposalForm::class));
        $createdAt = (new DateTime(datetime: '2021-06-03'));
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategory1', class: ProposalCategory::class));
        $proposal->setMedia(media: $fixtures->getReference(name: 'imageCafe', class: Media::class));
        $proposal->setReference(reference: 137);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposalProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalProjectWithOwner');
        $proposal->setTitle(title: 'Je propose, mais seulement pour Théo');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormProjectWithOwner', class: ProposalForm::class));
        $createdAt = (new DateTime(datetime: '2021-06-03'));
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setReference(reference: 138);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposalPhoneVerifiedRequirement' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalPhoneVerifiedRequirement');
        $proposal->setTitle(title: 'Je propose!');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPhoneRequired', class: ProposalForm::class));
        $createdAt = (new DateTime(datetime: '2021-06-03'));
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setReference(reference: 139);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposalSmsVote1' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalSmsVote1');
        $proposal->setTitle(title: 'proposalSmsVote1');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormSmsVote', class: ProposalForm::class));
        $createdAt = (new DateTime(datetime: '2021-06-03'));
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setReference(reference: 140);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposalSmsVote2' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalSmsVote2');
        $proposal->setTitle(title: 'proposalSmsVote2');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormSmsVote', class: ProposalForm::class));
        $createdAt = (new DateTime(datetime: '2021-06-03'));
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setReference(reference: 141);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'proposalSmsVote3' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalSmsVote3');
        $proposal->setTitle(title: 'proposalSmsVote3');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormSmsVote', class: ProposalForm::class));
        $createdAt = (new DateTime(datetime: '2021-06-03'));
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setReference(reference: 142);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategorySmsVote1', class: ProposalCategory::class));
    };

    yield 'proposalSmsVote4' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalSmsVote4');
        $proposal->setTitle(title: 'proposalSmsVote4');
        $proposal->setBody(body: 'TODO');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormSmsVote', class: ProposalForm::class));
        $createdAt = (new DateTime(datetime: '2021-06-03'));
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setReference(reference: 143);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
    };

    foreach (range(start: 1, end: 300) as $i) {
        yield 'proposalLocation' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposal = new Proposal();

            yield $proposal;
            $proposal->setId(id: 'proposalLocation' . $i);
            $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf' . $fixtures->faker->numberBetween(int1: 3, int2: 4), class: ProposalDistrict::class));
            $proposal->setAddress(address: $fixtures->faker->generateAddress([48.11, 48.70], [1.43, 3.50]));
            $proposal->setTitle(title: $fixtures->faker->sentence());
            $proposal->setBody(body: $fixtures->faker->paragraph(4));
            $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
            $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
            $createdAt = $fixtures->faker->dateTimeBetween('2022-04-15 10:30:00', '2023-04-15 10:30:00');
            $proposal->setCreatedAt(createdAt: $createdAt);
            $proposal->setReference(reference: $fixtures->faker->randomNumber(nbDigits: 6, strict: true));
            $proposal->setUpdatedAt(updatedAt: $createdAt);
            $proposal->setPublishedAt(publishedAt: $createdAt);
            $proposal->setUndraftAt(undraftAt: $createdAt);
            $proposal->setTheme(theme: $fixtures->getReference(name: 'theme' . $fixtures->faker->numberBetween(int1: 1, int2: 4), class: Theme::class));
            $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryBp3Idf' . $fixtures->faker->numberBetween(int1: 1, int2: 5), class: ProposalCategory::class));
        };
    }

    yield 'proposalLocationWithoutAddress' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalLocationWithoutAddress');
        $proposal->setTitle(title: 'Proposition sans adresse');
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf3', class: ProposalDistrict::class));
        $proposal->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2022-04-15 10:30:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setReference(reference: $fixtures->faker->randomNumber(nbDigits: 6, strict: true));
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
    };

    yield 'proposalOnlyVisibleByAdminAndMe' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalOnlyVisibleByAdminAndMe');
        $proposal->setTitle(title: 'Proposition de Valérie');
        $proposal->setBody(body: 'Cette proposition ne doit être visible que par Valérie, les administrateurs et les membres de son organisation');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormOrgaMember2', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2022-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setDistrict(district: $fixtures->getReference(name: 'districtIdf4', class: ProposalDistrict::class));
        $proposal->setAddress(address: $fixtures->faker->generateAddress([48.14329, 48.14329], [2.52663, 2.52663]));
        $proposal->setReference(reference: 972474);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme4', class: Theme::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryBp3Idf1', class: ProposalCategory::class));
    };

    yield 'proposalArchivingStepArchived' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalArchivingStepArchived');
        $proposal->setTitle(title: 'Proposition archivé');
        $proposal->setBody(body: 'Proposition archivé');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormArchiving', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 343021);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setIsArchived(isArchived: true);
    };

    yield 'proposalArchivingStepNotArchived' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalArchivingStepNotArchived');
        $proposal->setTitle(title: 'Proposition non archivé');
        $proposal->setBody(body: 'Proposition non archivé');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormArchiving', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 135679);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setIsArchived(isArchived: false);
    };

    yield 'proposalUserNotOrgaMember' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalUserNotOrgaMember');
        $proposal->setTitle(title: 'Proposition d\'un utilisateur externe sur un formulaire d\'organisation');
        $proposal->setBody(body: 'Proposition d\'un utilisateur externe sur un formulaire d\'organisation');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormOrgaMember2', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2022-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 540496);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
        $proposal->setTheme(theme: $fixtures->getReference(name: 'theme3', class: Theme::class));
        $proposal->setCategory(category: $fixtures->getReference(name: 'pCategoryBp3Idf3', class: ProposalCategory::class));
    };

    yield 'proposalWorkflowVoteA' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVoteA');
        $proposal->setTitle(title: 'Proposition A');
        $proposal->setBody(body: 'Proposition A');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 430724);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowVoteB' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVoteB');
        $proposal->setTitle(title: 'Proposition B');
        $proposal->setBody(body: 'Proposition B');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 203477);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowVoteC' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVoteC');
        $proposal->setTitle(title: 'Proposition C');
        $proposal->setBody(body: 'Proposition C');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 345827);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowVoteD' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVoteD');
        $proposal->setTitle(title: 'Proposition D');
        $proposal->setBody(body: 'Proposition D');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 576794);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowVoteE' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVoteE');
        $proposal->setTitle(title: 'Proposition E');
        $proposal->setBody(body: 'Proposition E');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 972474);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowVoteF' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVoteF');
        $proposal->setTitle(title: 'Proposition F');
        $proposal->setBody(body: 'Proposition F');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 993829);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowVote2-A' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVote2-A');
        $proposal->setTitle(title: 'Proposition 2-A');
        $proposal->setBody(body: 'Proposition 2-A');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote2', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 430750);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowVote2-B' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVote2-B');
        $proposal->setTitle(title: 'Proposition 2-B');
        $proposal->setBody(body: 'Proposition 2-B');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote2', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 479830);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowVote2-C' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVote2-C');
        $proposal->setTitle(title: 'Proposition 2-C');
        $proposal->setBody(body: 'Proposition 2-C');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote2', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 442567);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowVote2-D' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowVote2-D');
        $proposal->setTitle(title: 'Proposition 2-D');
        $proposal->setBody(body: 'Proposition 2-D');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowVote2', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 291821);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowCollectVoteA' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowCollectVoteA');
        $proposal->setTitle(title: 'Proposition Collect + Vote A');
        $proposal->setBody(body: 'Proposition Collect + Vote A');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowCollectVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 430724);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowCollectVoteB' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowCollectVoteB');
        $proposal->setTitle(title: 'Proposition Collect + Vote B');
        $proposal->setBody(body: 'Proposition Collect + Vote B');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowCollectVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 203477);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowCollectVoteC' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowCollectVoteC');
        $proposal->setTitle(title: 'Proposition Collect + Vote C');
        $proposal->setBody(body: 'Proposition Collect + Vote C');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowCollectVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 345827);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowCollectVoteD' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowCollectVoteD');
        $proposal->setTitle(title: 'Proposition Collect + Vote D');
        $proposal->setBody(body: 'Proposition Collect + Vote D');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowCollectVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 685785);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowCollectVoteE' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowCollectVoteE');
        $proposal->setTitle(title: 'Proposition Collect + Vote E');
        $proposal->setBody(body: 'Proposition Collect + Vote E');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowCollectVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 635256);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalWorkflowCollectVoteF' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalWorkflowCollectVoteF');
        $proposal->setTitle(title: 'Proposition Collect + Vote F');
        $proposal->setBody(body: 'Proposition Collect + Vote F');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormWorkflowCollectVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2023-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 126510);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalEmailingCollectVote1' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalEmailingCollectVote1');
        $proposal->setTitle(title: 'Proposition emailing 1 (vote au dépôt)');
        $proposal->setBody(body: 'Proposition 1 pour la campagne emailing (vote au dépôt)');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'pfEmailingCollectVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2025-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 255);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalEmailingCollectVote2' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalEmailingCollectVote2');
        $proposal->setTitle(title: 'Proposition emailing 2 (vote au dépôt)');
        $proposal->setBody(body: 'Proposition 2 pour la campagne emailing (vote au dépôt)');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'emailingUser17', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'pfEmailingCollectVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2025-07-05 15:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 256);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalEmailingSelectionVote1' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalEmailingSelectionVote1');
        $proposal->setTitle(title: 'Proposition emailing 1 (vote à la sélection)');
        $proposal->setBody(body: 'Proposition 1 pour la campagne emailing (vote à la sélection)');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'pfEmailingCollectNoVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2025-07-05 14:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 257);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'proposalEmailingSelectionVote2' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'proposalEmailingSelectionVote2');
        $proposal->setTitle(title: 'Proposition emailing 2 (vote à la sélection)');
        $proposal->setBody(body: 'Proposition 2 pour la campagne emailing (vote à la sélection)');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'emailingUser15', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'pfEmailingCollectNoVote', class: ProposalForm::class));
        $createdAt = new DateTime(datetime: '2025-07-05 15:55:00');
        $proposal->setCreatedAt(createdAt: $createdAt);
        $proposal->setPublishedAt(publishedAt: $createdAt);
        $proposal->setUndraftAt(undraftAt: $createdAt);
        $proposal->setReference(reference: 258);
        $proposal->setUpdatedAt(updatedAt: $createdAt);
    };

    yield 'petitionNoSignature' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionNoSignature');
        $proposal->setTitle(title: 'Pétition sans signature');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 1 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068801);
    };

    yield 'petitionInProgress' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionInProgress');
        $proposal->setTitle(title: 'Accélérer la rénovation énergétique des logements');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 2 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068802);
    };

    yield 'petitionAlmostReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionAlmostReached');
        $proposal->setTitle(title: 'Pétition proche du seuil (compteur à six chiffres)');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 3 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068803);
    };

    yield 'petitionThresholdReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionThresholdReached');
        $proposal->setTitle(title: 'Pétition au seuil, délai en cours');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 4 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068804);
    };

    yield 'petitionThresholdExceeded' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionThresholdExceeded');
        $proposal->setTitle(title: 'Pétition au-delà du seuil, délai en cours');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusPetitionSigning', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2026-06-01 10:00:00'))->modify(modifier: '+ 5 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068805);
    };

    yield 'petitionDeadlineReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionDeadlineReached');
        $proposal->setTitle(title: 'Pétition au seuil atteint, délai écoulé');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusPetitionClosed', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 1 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068806);
    };

    yield 'petitionArchived' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionArchived');
        $proposal->setTitle(title: 'Pétition archivée, seuil non atteint');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusPetitionClosed', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 2 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068807);
        $proposal->setIsArchived(isArchived: true);
    };

    yield 'petitionDeadlineNotArchivedYet' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionDeadlineNotArchivedYet');
        $proposal->setTitle(title: 'Pétition sous le seuil, délai écoulé');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusPetitionClosed', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 3 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068808);
    };

    yield 'petitionArchivedNoStatus' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionArchivedNoStatus');
        $proposal->setTitle(title: 'Pétition archivée sans statut');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 4 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068809);
        $proposal->setIsArchived(isArchived: true);
    };

    yield 'petitionArchivedLongStatus' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionArchivedLongStatus');
        $proposal->setTitle(title: 'Pétition archivée avec un statut long');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionThreshold', class: ProposalForm::class));
        $proposal->setStatus(status: $fixtures->getReference(name: 'statusPetitionClosed', class: Status::class));
        $publishedAt = (new DateTime(datetime: '2015-01-05 10:00:00'))->modify(modifier: '+ 5 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068810);
        $proposal->setIsArchived(isArchived: true);
    };

    yield 'petitionClosedStepReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionClosedStepReached');
        $proposal->setTitle(title: 'Pétition d\'une étape terminée, seuil atteint');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionClosed', class: ProposalForm::class));
        $publishedAt = (new DateTime(datetime: '2024-02-01 10:00:00'))->modify(modifier: '+ 1 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068811);
    };

    yield 'petitionClosedStepNotReached' => static function (PlatformFixtures $fixtures): Generator {
        $proposal = new Proposal();

        yield $proposal;
        $proposal->setId(id: 'petitionClosedStepNotReached');
        $proposal->setTitle(title: 'Pétition d\'une étape terminée, seuil non atteint');
        $proposal->setSummary(summary: 'Massifier la rénovation des passoires thermiques.');
        $proposal->setBody(body: 'Massifier la rénovation des passoires thermiques pour réduire les factures et les émissions de gaz à effet de serre des logements.');
        $proposal->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $proposal->setProposalForm(proposalForm: $fixtures->getReference(name: 'proposalFormPetitionClosed', class: ProposalForm::class));
        $publishedAt = (new DateTime(datetime: '2024-02-01 10:00:00'))->modify(modifier: '+ 2 minutes');
        $proposal->setPublishedAt(publishedAt: $publishedAt);
        $proposal->setCreatedAt(createdAt: $publishedAt);
        $proposal->setUpdatedAt(updatedAt: $publishedAt);
        $proposal->setUndraftAt(undraftAt: $publishedAt);
        $proposal->setReference(reference: 2068812);
    };
})();
