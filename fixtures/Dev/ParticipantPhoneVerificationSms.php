<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ParticipantPhoneVerificationSms;

return (static function (): Generator {
    yield 'participantPhoneVerifSmsConfirmed' => static function (PlatformFixtures $fixtures): Generator {
        $participantPhoneVerificationSms = new ParticipantPhoneVerificationSms();

        yield $participantPhoneVerificationSms;
        $participantPhoneVerificationSms->setId(id: 'participantPhoneVerifSmsConfirmed');
        $participantPhoneVerificationSms->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
        $participantPhoneVerificationSms->setStatus(status: 'APPROVED');
        $participantPhoneVerificationSms->setCreatedAt(createdAt: new DateTime(datetime: '2021-12-08 17:01:53'));
    };

    yield 'participantPhoneVerifSmsPending' => static function (PlatformFixtures $fixtures): Generator {
        $participantPhoneVerificationSms = new ParticipantPhoneVerificationSms();

        yield $participantPhoneVerificationSms;
        $participantPhoneVerificationSms->setId(id: 'participantPhoneVerifSmsPending');
        $participantPhoneVerificationSms->setParticipant(participant: $fixtures->getReference(name: 'participant2', class: Participant::class));
        $participantPhoneVerificationSms->setStatus(status: 'PENDING');
        $participantPhoneVerificationSms->setCreatedAt(createdAt: new DateTime(datetime: '2021-12-08 17:01:53'));
    };
})();
