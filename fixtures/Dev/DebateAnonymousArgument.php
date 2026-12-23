<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Enum\ForOrAgainstType;

return (static function (): Generator {
    yield 'DebateAnonymousArgumentFor1' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousArgument = new DebateAnonymousArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateAnonymousArgument;
        $debateAnonymousArgument->setId(id: 'DebateAnonymousArgumentFor1');
        $debateAnonymousArgument->setIpAddress(ipAddress: '1.1.1.1');
        $debateAnonymousArgument->setType(type: ForOrAgainstType::FOR);
        $debateAnonymousArgument->setBody(body: 'Freedom for da ganja man');
        $debateAnonymousArgument->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousArgument->setCreatedAt(createdAt: new DateTime(datetime: '2021-05-01 00:00:00'));
        $debateAnonymousArgument->setPublishedAt(publishedAt: new DateTime(datetime: '2021-05-01 01:00:00'));
        $debateAnonymousArgument->setToken(token: 'jesuisletokendudebateanonymousargumentfor1');
        $debateAnonymousArgument->setEmail(email: 'kevin94@hotmail.com');
        $debateAnonymousArgument->setUsername(username: 'rasta94');
        $debateAnonymousArgument->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'DebateAnonymousArgumentAgainst1' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousArgument = new DebateAnonymousArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateAnonymousArgument;
        $debateAnonymousArgument->setId(id: 'DebateAnonymousArgumentAgainst1');
        $debateAnonymousArgument->setIpAddress(ipAddress: '1.1.1.1');
        $debateAnonymousArgument->setType(type: ForOrAgainstType::AGAINST);
        $debateAnonymousArgument->setBody(body: 'Encore un truc de jeunes');
        $debateAnonymousArgument->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $debateAnonymousArgument->setCreatedAt(createdAt: new DateTime(datetime: '2021-05-01 00:00:00'));
        $debateAnonymousArgument->setToken(token: 'jesuisletokendudebateanonymousargumentagainst1');
        $debateAnonymousArgument->setEmail(email: 'jeannine1957@laposte.fr');
    };

    yield 'daaEmailingFor' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousArgument = new DebateAnonymousArgument(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));

        yield $debateAnonymousArgument;
        $debateAnonymousArgument->setId(id: 'daaEmailingFor');
        $debateAnonymousArgument->setIpAddress(ipAddress: '1.1.1.1');
        $debateAnonymousArgument->setType(type: ForOrAgainstType::FOR);
        $debateAnonymousArgument->setBody(body: 'Meh');
        $debateAnonymousArgument->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $publishedAt = new DateTime(datetime: '2025-08-09 00:00:00');
        $debateAnonymousArgument->setPublishedAt(publishedAt: $publishedAt);
        $debateAnonymousArgument->setCreatedAt(createdAt: $publishedAt);
        $debateAnonymousArgument->setToken(token: 'daa_fake_token_for');
        $debateAnonymousArgument->setEmail(email: 'fake.email.for@cap-collectif.com');
        $debateAnonymousArgument->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'daaEmailingAgainst' => static function (PlatformFixtures $fixtures): Generator {
        $debateAnonymousArgument = new DebateAnonymousArgument(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));

        yield $debateAnonymousArgument;
        $debateAnonymousArgument->setId(id: 'daaEmailingAgainst');
        $debateAnonymousArgument->setIpAddress(ipAddress: '2.2.2.2');
        $debateAnonymousArgument->setType(type: ForOrAgainstType::AGAINST);
        $debateAnonymousArgument->setBody(body: 'Meuh');
        $debateAnonymousArgument->setNavigator(navigator: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/88.0.4324.192 Safari/537.36');
        $publishedAt = new DateTime(datetime: '2025-08-09 00:00:00');
        $debateAnonymousArgument->setPublishedAt(publishedAt: $publishedAt);
        $debateAnonymousArgument->setCreatedAt(createdAt: $publishedAt);
        $debateAnonymousArgument->setToken(token: 'daa_fake_token_against');
        $debateAnonymousArgument->setEmail(email: 'fake.email.against@cap-collectif.com');
        $debateAnonymousArgument->setConsentInternalCommunication(consentInternalCommunication: true);
    };
})();
