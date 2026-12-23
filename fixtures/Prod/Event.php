<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'event1' => static function (PlatformFixtures $fixtures): Generator {
        $event = new Event();

        yield $event;
        $event->setEnabled(enabled: true);
        $event->setStartAt(startAt: new DateTime(datetime: '2030-01-01'));
        $event->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $event->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $event->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $event->setMedia(media: $fixtures->getReference(name: 'MediaProject3', class: Media::class));
        $event->setGuestListEnabled(guestListEnabled: true);
        $event->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $event->setAddressJson(addressJson: '[{"address_components":[{"long_name":"Paris","short_name":"Paris","types":["locality","political"]},{"long_name":"Département de Paris","short_name":"Département de Paris","types":["administrative_area_level_2","political"]},{"long_name":"Île-de-France","short_name":"IDF","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"formatted_address":"Paris, France","geometry":{"bounds":{"south":48.8155622,"west":2.2242191,"north":48.9021475,"east":2.4698509},"location":{"lat":48.856614,"lng":2.3522219},"location_type":"APPROXIMATE","viewport":{"south":48.8155622,"west":2.2242191,"north":48.9021475,"east":2.4698509}},"place_id":"ChIJD7fiBh9u5kcRYJSMaMOCCwQ","types":["locality","political"]}]');
    };
})();
