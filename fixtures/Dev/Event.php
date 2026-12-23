<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventReview;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Theme;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'event1' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event1');
        $event->setLat(lat: 45.7012741);
        $event->setLng(lng: 4.7959638);
        $event->setAddress(address: '111 Avenue Clémenceau');
        $event->setCity(city: 'Lyon');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2032-03-01')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2032-03-10')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user5', class: Owner::class));
        $event->setGuestListEnabled(guestListEnabled: true);
        $event->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $event->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $event->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01')));
        $event->setAddressJson(addressJson: '[{"address_components":[{"long_name":"111","short_name":"111","types":["street_number"]},{"long_name":"Rue Georges Clemenceau","short_name":"Rue Georges Clemenceau","types":["route"]},{"long_name":"Sainte-Foy-l\u00e8s-Lyon","short_name":"Sainte-Foy-l\u00e8s-Lyon","types":["locality","political"]},{"long_name":"Rh\u00f4ne","short_name":"Rh\u00f4ne","types":["administrative_area_level_2","political"]},{"long_name":"Auvergne-Rh\u00f4ne-Alpes","short_name":"Auvergne-Rh\u00f4ne-Alpes","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"69110","short_name":"69110","types":["postal_code"]}],"formatted_address":"111 Rue Georges Clemenceau, 69110 Sainte-Foy-l\u00e8s-Lyon, France","geometry":{"location":{"lat":45.7417672,"lng":4.8058097},"location_type":"RANGE_INTERPOLATED","viewport":{"northeast":{"lat":45.74311618029149,"lng":4.807158680291503},"southwest":{"lat":45.74041821970849,"lng":4.804460719708498}}},"place_id":"Ej4xMTEgUnVlIEdlb3JnZXMgQ2xlbWVuY2VhdSwgNjkxMTAgU2FpbnRlLUZveS1sw6hzLUx5b24sIEZyYW5jZSIaEhgKFAoSCQ_BwZLB6_RHESAaJ_l8KGIrEG8","types":["street_address"]}]');
        $event->setMaxRegistrations(maxRegistrations: 60);
    };

    yield 'event2' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event2');
        $event->setEnabled(enabled: true);
        $event->setLat(lat: 48.858243);
        $event->setLng(lng: 2.294515);
        $event->setAddress(address: 'Tour Eiffel');
        $event->setZipCode(zipCode: '75007');
        $event->setCity(city: 'Paris');
        $event->setStartAt(startAt: (new DateTime(datetime: '2030-03-10')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2032-06-15')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user2', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user2', class: Owner::class));
        $event->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $event->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-02')));
        $event->setAddressJson(addressJson: '[{"address_components":[{"long_name":"Tour Eiffel","short_name":"Tour Eiffel","types":["bus_station","establishment","point_of_interest","transit_station"]},{"long_name":"Paris","short_name":"Paris","types":["locality","political"]},{"long_name":"Paris","short_name":"Paris","types":["administrative_area_level_2","political"]},{"long_name":"\u00cele-de-France","short_name":"\u00cele-de-France","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"75007","short_name":"75007","types":["postal_code"]}],"formatted_address":"Tour Eiffel, 75007 Paris, France","geometry":{"location":{"lat":48.860489,"lng":2.2959102},"location_type":"GEOMETRIC_CENTER","viewport":{"northeast":{"lat":48.8618379802915,"lng":2.297259180291502},"southwest":{"lat":48.85914001970851,"lng":2.294561219708498}}},"place_id":"ChIJARsZE-Fv5kcRr1x6No4iL28","plus_code":{"compound_code":"V76W+59 Paris, France","global_code":"8FW4V76W+59"},"types":["bus_station","establishment","point_of_interest","transit_station"]}]');
    };

    yield 'event3' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event3');
        $event->setEnabled(enabled: true);
        $event->setLat(lat: 45.178658);
        $event->setLng(lng: 5.725499);
        $event->setAddress(address: 'Optique Moreau, 48 Rue de Stalingrad');
        $event->setCity(city: 'Grenoble');
        $event->setZipCode(zipCode: '38000');
        $event->setStartAt(startAt: (new DateTime(datetime: '2032-06-10')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2035-03-16')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user3', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user3', class: Owner::class));
        $event->setMedia(media: $fixtures->getReference(name: 'MediaProject3', class: Media::class));
        $event->setGuestListEnabled(guestListEnabled: true);
        $event->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-03')));
        $event->setAddressJson(addressJson: '[{"address_components":[{"long_name":"48","short_name":"48","types":["street_number"]},{"long_name":"Rue de Stalingrad","short_name":"Rue de Stalingrad","types":["route"]},{"long_name":"Grenoble","short_name":"Grenoble","types":["locality","political"]},{"long_name":"Is\u00e8re","short_name":"Is\u00e8re","types":["administrative_area_level_2","political"]},{"long_name":"Auvergne-Rh\u00f4ne-Alpes","short_name":"Auvergne-Rh\u00f4ne-Alpes","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"38000","short_name":"38000","types":["postal_code"]}],"formatted_address":"48 Rue de Stalingrad, 38000 Grenoble, France","geometry":{"location":{"lat":45.1785573,"lng":5.725935499999999},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":45.1799062802915,"lng":5.727284480291502},"southwest":{"lat":45.17720831970851,"lng":5.724586519708497}}},"place_id":"ChIJCY6gF5T0ikcRzf3RXiLszMo","plus_code":{"compound_code":"5PHG+F7 Grenoble, France","global_code":"8FQ75PHG+F7"},"types":["establishment","health","point_of_interest","store"]}]');
        $event->setMeasurable(measurable: true);
        $event->setMaxRegistrations(maxRegistrations: 2);
    };

    yield 'event4' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event4');
        $event->setEnabled(enabled: true);
        $event->setLat(lat: 45.747947);
        $event->setLng(lng: 4.838041);
        $event->setStartAt(startAt: (new DateTime(datetime: '2032-01-01')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2045-03-10')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user4', class: Owner::class));
        $event->setMedia(media: $fixtures->getReference(name: 'MediaIdea1', class: Media::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-04')));
        $event->setMeasurable(measurable: true);
        $event->setMaxRegistrations(maxRegistrations: 3);
    };

    yield 'event5' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event5');
        $event->setLat(lat: 45.748041);
        $event->setLng(lng: 4.840284);
        $event->setAddress(address: '101 rue d\'Angers');
        $event->setCity(city: 'Lyon');
        $event->setZipCode(zipCode: '69007');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: new DateTime(datetime: '2014-02-11'));
        $event->setEndAt(endAt: new DateTime(datetime: '2014-02-12'));
        $event->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user5', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-05')));
        $event->setAddressJson(addressJson: '[{"address_components":[{"long_name":"101","short_name":"101","types":["street_number"]},{"long_name":"Rue d\u0027Anvers","short_name":"Rue d\u0027Anvers","types":["route"]},{"long_name":"Lyon","short_name":"Lyon","types":["locality","political"]},{"long_name":"Rh\u00f4ne","short_name":"Rh\u00f4ne","types":["administrative_area_level_2","political"]},{"long_name":"Auvergne-Rh\u00f4ne-Alpes","short_name":"Auvergne-Rh\u00f4ne-Alpes","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"69007","short_name":"69007","types":["postal_code"]}],"formatted_address":"101 Rue d\u0027Anvers, 69007 Lyon, France","geometry":{"location":{"lat":45.7479199,"lng":4.840617},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":45.7492688802915,"lng":4.841965980291502},"southwest":{"lat":45.7465709197085,"lng":4.839268019708498}}},"partial_match":true,"place_id":"ChIJ1eTj80bq9EcRrNwEr2-V3kU","plus_code":{"compound_code":"PRXR+56 Lyon, France","global_code":"8FQ6PRXR+56"},"types":["street_address"]}]');
    };

    yield 'event6' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event6');
        $event->setLat(lat: 45.781327);
        $event->setLng(lng: 4.830676);
        $event->setAddress(address: '103 Grande Rue de la Croix-Rousse');
        $event->setZipCode(zipCode: '69004');
        $event->setCity(city: 'Lyon');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2032-02-01')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2040-02-02')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-06')));
        $event->setAddressJson(addressJson: '[{"address_components":[{"long_name":"103","short_name":"103","types":["street_number"]},{"long_name":"Grande Rue de la Croix-Rousse","short_name":"Grande Rue de la Croix-Rousse","types":["route"]},{"long_name":"Lyon","short_name":"Lyon","types":["locality","political"]},{"long_name":"Rh\u00f4ne","short_name":"Rh\u00f4ne","types":["administrative_area_level_2","political"]},{"long_name":"Auvergne-Rh\u00f4ne-Alpes","short_name":"Auvergne-Rh\u00f4ne-Alpes","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"69004","short_name":"69004","types":["postal_code"]}],"formatted_address":"103 Grande Rue de la Croix-Rousse, 69004 Lyon, France","geometry":{"location":{"lat":45.7817345,"lng":4.8305811},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":45.78308348029149,"lng":4.831930080291502},"southwest":{"lat":45.7803855197085,"lng":4.829232119708498}}},"place_id":"ChIJjTMnvR_r9EcRYmk8W0oMmC0","plus_code":{"compound_code":"QRJJ+M6 Lyon, France","global_code":"8FQ6QRJJ+M6"},"types":["street_address"]}]');
    };

    yield 'event7' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event7');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2029-01-01')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2060-05-05')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user2', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user2', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-07')));
    };

    yield 'event8' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event8');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2029-03-03')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2060-09-09')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user3', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user3', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-08')));
        $event->addStep(step: $fixtures->getReference(name: 'collectstepIdf', class: AbstractStep::class));
    };

    yield 'event9' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event9');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2030-11-03')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2030-11-08')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user4', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-09')));
        $event->setCommentable(commentable: false);
        $event->addStep(step: $fixtures->getReference(name: 'collectstepIdf', class: AbstractStep::class));
    };

    yield 'event10' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event10');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2030-11-11')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2030-11-13')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user5', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-10')));
        $event->addStep(step: $fixtures->getReference(name: 'collectstepIdf', class: AbstractStep::class));
    };

    yield 'event11' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'event11');
        $event->setEnabled(enabled: false);
        $event->setStartAt(startAt: (new DateTime(datetime: '2030-11-13')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2030-11-14')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-11')));
    };

    yield 'event12' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'evenementPresentSansDateDeFin');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: new DateTime(datetime: '2019-08-07'));
        $event->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user2', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user2', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-12')));
    };

    yield 'event13' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'evenementPasseSansDateDeFin');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2018-11-14')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user3', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user3', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user3', class: Owner::class));
        $event->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $event->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $event->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-13')));
    };

    yield 'event14' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'evenementFutureSansDateDeFin');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2027-11-14')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user4', class: Owner::class));
        $event->setZipCode(zipCode: '07400');
        $event->setCity(city: 'Meysse');
        $event->setAddress(address: '1 rue chevrière');
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-14')));
        $event->setAddressJson(addressJson: '[{"address_components" : [ {"long_name" : "1","short_name" : "1","types" : [ "street_number" ] }, {"long_name" : "Rue Chevrière","short_name" : "Rue Chevrière","types" : [ "route" ] }, {"long_name" : "Meysse","short_name" : "Meysse","types" : [ "locality", "political" ] }, {"long_name" : "Ardèche","short_name" : "Ardèche","types" : [ "administrative_area_level_2", "political" ] }, {"long_name" : "Auvergne-Rhône-Alpes","short_name" : "Auvergne-Rhône-Alpes","types" : [ "administrative_area_level_1", "political" ] }, {"long_name" : "France","short_name" : "FR","types" : [ "country", "political" ] }, {"long_name" : "07400","short_name" : "07400","types" : [ "postal_code" ] }],"formatted_address" : "1 Rue Chevrière, 07400 Meysse, France","geometry" : { "location" : {"lat" : 44.609786,"lng" : 4.7250767 }, "location_type" : "ROOFTOP", "viewport" : {"northeast" : { "lat" : 44.6111349802915, "lng" : 4.726425680291502},"southwest" : { "lat" : 44.6084370197085, "lng" : 4.723727719708497} }},"place_id" : "ChIJxdE9Avk_tRIR1LmllEhge_g","plus_code" : { "compound_code" : "JP5G+W2 Meysse, France", "global_code" : "8FP6JP5G+W2"},"types" : ["street_address"]}]');
    };

    yield 'event15' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventCreateByAUserReviewAwaiting');
        $event->setStartAt(startAt: (new DateTime(datetime: '2027-01-14')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user5', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-14')));
        $event->setAddressJson(addressJson: '[{"address_components" : [ {"long_name" : "1","short_name" : "1","types" : [ "street_number" ] }, {"long_name" : "Rue Chevrière","short_name" : "Rue Chevrière","types" : [ "route" ] }, {"long_name" : "Meysse","short_name" : "Meysse","types" : [ "locality", "political" ] }, {"long_name" : "Ardèche","short_name" : "Ardèche","types" : [ "administrative_area_level_2", "political" ] }, {"long_name" : "Auvergne-Rhône-Alpes","short_name" : "Auvergne-Rhône-Alpes","types" : [ "administrative_area_level_1", "political" ] }, {"long_name" : "France","short_name" : "FR","types" : [ "country", "political" ] }, {"long_name" : "07400","short_name" : "07400","types" : [ "postal_code" ] }],"formatted_address" : "1 Rue Chevrière, 07400 Meysse, France","geometry" : { "location" : {"lat" : 44.609786,"lng" : 4.7250767 }, "location_type" : "ROOFTOP", "viewport" : {"northeast" : { "lat" : 44.6111349802915, "lng" : 4.726425680291502},"southwest" : { "lat" : 44.6084370197085, "lng" : 4.723727719708497} }},"place_id" : "ChIJxdE9Avk_tRIR1LmllEhge_g","plus_code" : { "compound_code" : "JP5G+W2 Meysse, France", "global_code" : "8FP6JP5G+W2"},"types" : ["street_address"]}]');
        $event->setReview(review: $fixtures->getReference(name: 'eventReview1', class: EventReview::class));
        $event->setMedia(media: $fixtures->getReference(name: 'EventAwaiting', class: Media::class));
    };

    yield 'event16' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventCreateByAUserReviewApproved');
        $event->setGuestListEnabled(guestListEnabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2027-04-14')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user5', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-04-14')));
        $event->setAddressJson(addressJson: '[{"address_components" : [ {"long_name" : "1","short_name" : "1","types" : [ "street_number" ] }, {"long_name" : "Rue Chevrière","short_name" : "Rue Chevrière","types" : [ "route" ] }, {"long_name" : "Meysse","short_name" : "Meysse","types" : [ "locality", "political" ] }, {"long_name" : "Ardèche","short_name" : "Ardèche","types" : [ "administrative_area_level_2", "political" ] }, {"long_name" : "Auvergne-Rhône-Alpes","short_name" : "Auvergne-Rhône-Alpes","types" : [ "administrative_area_level_1", "political" ] }, {"long_name" : "France","short_name" : "FR","types" : [ "country", "political" ] }, {"long_name" : "07400","short_name" : "07400","types" : [ "postal_code" ] }],"formatted_address" : "1 Rue Chevrière, 07400 Meysse, France","geometry" : { "location" : {"lat" : 44.609786,"lng" : 4.7250767 }, "location_type" : "ROOFTOP", "viewport" : {"northeast" : { "lat" : 44.6111349802915, "lng" : 4.726425680291502},"southwest" : { "lat" : 44.6084370197085, "lng" : 4.723727719708497} }},"place_id" : "ChIJxdE9Avk_tRIR1LmllEhge_g","plus_code" : { "compound_code" : "JP5G+W2 Meysse, France", "global_code" : "8FP6JP5G+W2"},"types" : ["street_address"]}]');
        $event->setReview(review: $fixtures->getReference(name: 'eventReview2', class: EventReview::class));
    };

    yield 'event17' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventCreateByAUserReviewRefused');
        $event->setStartAt(startAt: (new DateTime(datetime: '2027-06-14')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user5', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-06-14')));
        $event->setAddressJson(addressJson: '[{"address_components":[{"long_name":"103","short_name":"103","types":["street_number"]},{"long_name":"Grande Rue de la Croix-Rousse","short_name":"Grande Rue de la Croix-Rousse","types":["route"]},{"long_name":"Lyon","short_name":"Lyon","types":["locality","political"]},{"long_name":"Rh\u00f4ne","short_name":"Rh\u00f4ne","types":["administrative_area_level_2","political"]},{"long_name":"Auvergne-Rh\u00f4ne-Alpes","short_name":"Auvergne-Rh\u00f4ne-Alpes","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"69004","short_name":"69004","types":["postal_code"]}],"formatted_address":"103 Grande Rue de la Croix-Rousse, 69004 Lyon, France","geometry":{"location":{"lat":45.7817345,"lng":4.8305811},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":45.78308348029149,"lng":4.831930080291502},"southwest":{"lat":45.7803855197085,"lng":4.829232119708498}}},"place_id":"ChIJjTMnvR_r9EcRYmk8W0oMmC0","plus_code":{"compound_code":"QRJJ+M6 Lyon, France","global_code":"8FQ6QRJJ+M6"},"types":["street_address"]}]');
        $event->setReview(review: $fixtures->getReference(name: 'eventReview3', class: EventReview::class));
    };

    yield 'event18' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventDeleted');
        $event->setEnabled(enabled: false);
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2014-11-10')));
        $event->setDeletedAt(deletedAt: (new DateTime(datetime: '2014-11-14')));
        $event->setStartAt(startAt: (new DateTime(datetime: '2010-11-14')));
        $event->setBody(body: 'deleted event');
    };

    yield 'event19' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventCreateByAUserReviewApprovedEn');
        $event->setStartAt(startAt: (new DateTime(datetime: '2027-04-14')));
        $event->setAuthor(author: $fixtures->getReference(name: 'english_user', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'english_user', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'english_user', class: Owner::class));
        $event->setLink(link: 'http://www.england.uk');
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-04-14')));
        $event->setAddressJson(addressJson: '[{"address_components" : [ {"long_name" : "1","short_name" : "1","types" : [ "street_number" ] }, {"long_name" : "Rue Chevrière","short_name" : "Rue Chevrière","types" : [ "route" ] }, {"long_name" : "Meysse","short_name" : "Meysse","types" : [ "locality", "political" ] }, {"long_name" : "Ardèche","short_name" : "Ardèche","types" : [ "administrative_area_level_2", "political" ] }, {"long_name" : "Auvergne-Rhône-Alpes","short_name" : "Auvergne-Rhône-Alpes","types" : [ "administrative_area_level_1", "political" ] }, {"long_name" : "France","short_name" : "FR","types" : [ "country", "political" ] }, {"long_name" : "07400","short_name" : "07400","types" : [ "postal_code" ] }],"formatted_address" : "1 Rue Chevrière, 07400 Meysse, France","geometry" : { "location" : {"lat" : 44.609786,"lng" : 4.7250767 }, "location_type" : "ROOFTOP", "viewport" : {"northeast" : { "lat" : 44.6111349802915, "lng" : 4.726425680291502},"southwest" : { "lat" : 44.6084370197085, "lng" : 4.723727719708497} }},"place_id" : "ChIJxdE9Avk_tRIR1LmllEhge_g","plus_code" : { "compound_code" : "JP5G+W2 Meysse, France", "global_code" : "8FP6JP5G+W2"},"types" : ["street_address"]}]');
        $event->setReview(review: $fixtures->getReference(name: 'eventReview4', class: EventReview::class));
    };

    yield 'event20' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventCreateByAUserReviewRefusedEn');
        $event->setStartAt(startAt: (new DateTime(datetime: '2027-06-14')));
        $event->setAuthor(author: $fixtures->getReference(name: 'english_user', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'english_user', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'english_user', class: Owner::class));
        $event->setLink(link: 'http://www.england.uk');
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-06-14')));
        $event->setAddressJson(addressJson: '[{"address_components":[{"long_name":"103","short_name":"103","types":["street_number"]},{"long_name":"Grande Rue de la Croix-Rousse","short_name":"Grande Rue de la Croix-Rousse","types":["route"]},{"long_name":"Lyon","short_name":"Lyon","types":["locality","political"]},{"long_name":"Rh\u00f4ne","short_name":"Rh\u00f4ne","types":["administrative_area_level_2","political"]},{"long_name":"Auvergne-Rh\u00f4ne-Alpes","short_name":"Auvergne-Rh\u00f4ne-Alpes","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"69004","short_name":"69004","types":["postal_code"]}],"formatted_address":"103 Grande Rue de la Croix-Rousse, 69004 Lyon, France","geometry":{"location":{"lat":45.7817345,"lng":4.8305811},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":45.78308348029149,"lng":4.831930080291502},"southwest":{"lat":45.7803855197085,"lng":4.829232119708498}}},"place_id":"ChIJjTMnvR_r9EcRYmk8W0oMmC0","plus_code":{"compound_code":"QRJJ+M6 Lyon, France","global_code":"8FQ6QRJJ+M6"},"types":["street_address"]}]');
        $event->setReview(review: $fixtures->getReference(name: 'eventReview5', class: EventReview::class));
    };

    yield 'event21' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'cosmopoliteEvent');
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: (new DateTime(datetime: '2020-02-17')));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2020-02-28')));
    };

    yield 'event22' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventReviewRefusedWithoutComment');
        $event->setStartAt(startAt: (new DateTime(datetime: '2027-06-14')));
        $event->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user5', class: Owner::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2015-06-14')));
        $event->setAddressJson(addressJson: '[{"address_components":[{"long_name":"103","short_name":"103","types":["street_number"]},{"long_name":"Grande Rue de la Croix-Rousse","short_name":"Grande Rue de la Croix-Rousse","types":["route"]},{"long_name":"Lyon","short_name":"Lyon","types":["locality","political"]},{"long_name":"Rh\u00f4ne","short_name":"Rh\u00f4ne","types":["administrative_area_level_2","political"]},{"long_name":"Auvergne-Rh\u00f4ne-Alpes","short_name":"Auvergne-Rh\u00f4ne-Alpes","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]},{"long_name":"69004","short_name":"69004","types":["postal_code"]}],"formatted_address":"103 Grande Rue de la Croix-Rousse, 69004 Lyon, France","geometry":{"location":{"lat":45.7817345,"lng":4.8305811},"location_type":"ROOFTOP","viewport":{"northeast":{"lat":45.78308348029149,"lng":4.831930080291502},"southwest":{"lat":45.7803855197085,"lng":4.829232119708498}}},"place_id":"ChIJjTMnvR_r9EcRYmk8W0oMmC0","plus_code":{"compound_code":"QRJJ+M6 Lyon, France","global_code":"8FQ6QRJJ+M6"},"types":["street_address"]}]');
        $event->setReview(review: $fixtures->getReference(name: 'eventReview6', class: EventReview::class));
    };

    yield 'eventWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventWithOwner');
        $event->setStartAt(startAt: (new DateTime(datetime: '2020-05-28')));
        $event->setAuthor(author: $fixtures->getReference(name: 'userTheo', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2020-05-28')));
        $event->setEnabled(enabled: true);
        $event->addProject(project: $fixtures->getReference(name: 'projectIdf', class: Project::class));
        $event->addStep(step: $fixtures->getReference(name: 'collectstepIdf', class: AbstractStep::class));
        $event->addStep(step: $fixtures->getReference(name: 'selectionStepIdfAnalyse', class: AbstractStep::class));
    };

    yield 'eventParthenay' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventParthenay');
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2022-10-04')));
        $event->setStartAt(startAt: (new DateTime(datetime: '2030-05-12')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2030-05-14')));
        $event->setEnabled(enabled: true);
        $event->setOwner(owner: $fixtures->getReference(name: 'organization1', class: Owner::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
    };

    yield 'eventOrganizationDeleted' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setId(id: 'eventOrganizationDeleted');
        $event->setCreatedAt(createdAt: (new DateTime(datetime: '2022-10-04')));
        $event->setStartAt(startAt: (new DateTime(datetime: '2030-05-12')));
        $event->setEndAt(endAt: (new DateTime(datetime: '2030-05-14')));
        $event->setEnabled(enabled: false);
        $event->setOwner(owner: $fixtures->getReference(name: 'organization1', class: Owner::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $event->setDeletedAt(deletedAt: (new DateTime(datetime: '2022-10-20')));
    };
})();
