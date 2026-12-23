<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Reply;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'participant1' => static function (PlatformFixtures $fixtures): Generator {
        $participant = new Participant();

        yield $participant;
        $participant->setId(id: 'participant1');
        $participant->setFirstname(firstname: 'Participant1 firstname');
        $participant->setLastname(lastname: 'Participant1 lastname');
        $participant->setUsername(username: 'JohnDoe');
        $participant->setEmail(email: 'participant1@cap-collectif.com');
        $participant->setPhone(phone: '+33602020202');
        $participant->setPostalAddress(postalAddress: '[{"address_components": [{ "long_name": "10", "short_name": "10", "types": ["street_number"] },{ "long_name": "Rue de la Savate", "short_name": "Rue de la Savate", "types": ["route"] },{ "long_name": "Awans", "short_name": "Awans", "types": ["locality", "political"] },{ "long_name": "Liège", "short_name": "LG", "types": ["administrative_area_level_2", "political"] },{ "long_name": "Région Wallonne", "short_name": "Région Wallonne", "types": ["administrative_area_level_1", "political"] },{ "long_name": "Belgium", "short_name": "BE", "types": ["country", "political"] },{ "long_name": "4340", "short_name": "4340", "types": ["postal_code"] }],"formatted_address": "Rue de la Savate 10, 4340 Awans, Belgium","geometry": {"location": { "lat": 50.7228035, "lng": 5.464624 },"location_type": "ROOFTOP","viewport": {"south": 50.7214585197085,"west": 5.463225469708497,"north": 50.72415648029149,"east": 5.465923430291502}},"place_id": "ChIJ1T224zPjwEcR1kNhE8iPg_k","plus_code": { "compound_code": "PFF7+4R Awans, Belgium", "global_code": "9F27PFF7+4R" },"types": ["street_address"]}]');
        $participant->setZipCode(zipCode: '75018');
        $participant->setDateOfBirth(dateOfBirth: new DateTime(datetime: '2023-02-01'));
        $participant->setPhoneConfirmed(phoneConfirmed: true);
        $participant->setToken(token: 'fakeToken1');
        $participant->setLocale(locale: 'fr-FR');
        $participant->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $participant->setCreatedAt(createdAt: (new DateTime(datetime: '2020-01-14')));
        $participant->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'participant2' => static function (PlatformFixtures $fixtures): Generator {
        $participant = new Participant();

        yield $participant;
        $participant->setId(id: 'participant2');
        $participant->setFirstname(firstname: 'Participant2 firstname');
        $participant->setLastname(lastname: 'Participant2 lastname');
        $participant->setEmail(email: 'participant2@cap-collectif.com');
        $participant->setZipCode(zipCode: '75015');
        $participant->setDateOfBirth(dateOfBirth: new DateTime(datetime: '2023-03-01'));
        $participant->setToken(token: 'fakeToken2');
        $participant->addReply(reply: $fixtures->getReference(name: 'replyAnonymous2', class: Reply::class));
        $participant->addVote(vote: $fixtures->getReference(name: 'proposalSelectionVote1', class: AbstractVote::class));
        $participant->addVote(vote: $fixtures->getReference(name: 'proposalSelectionVote53', class: AbstractVote::class));
        $participant->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
        $participant->setCreatedAt(createdAt: (new DateTime(datetime: '2021-01-14')));
    };

    yield 'participant3' => static function (PlatformFixtures $fixtures): Generator {
        $participant = new Participant();

        yield $participant;
        $participant->setId(id: 'participant3');
        $participant->setFirstname(firstname: 'Toto');
        $participant->setLastname(lastname: 'Lasticot');
        $participant->setEmail(email: 'tlasticot@cap-collectif.com');
        $participant->setPhone(phone: '+3300000000');
        $participant->setZipCode(zipCode: '75010');
        $participant->setDateOfBirth(dateOfBirth: new DateTime(datetime: '2023-07-01'));
        $participant->setToken(token: 'fakeToken3');
        $participant->setUser(user: null);
        $participant->setCreatedAt(createdAt: (new DateTime(datetime: '2022-01-14')));
    };

    yield 'participantEmailingCampaign1' => static function (PlatformFixtures $fixtures): Generator {
        $participant = new Participant();

        yield $participant;
        $participant->setId(id: 'participantEmailingCampaign1');
        $participant->setFirstname(firstname: 'Amélie');
        $participant->setLastname(lastname: 'Campagne');
        $participant->setEmail(email: 'amelis.campagne@cap-collectif.com');
        $participant->setPhone(phone: '+3300000000');
        $participant->setZipCode(zipCode: '75010');
        $participant->setDateOfBirth(dateOfBirth: new DateTime(datetime: '1990-07-01'));
        $participant->setToken(token: 'fakeTokenAmelieCampagne');
        $participant->setUser(user: null);
        $participant->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-14')));
        $participant->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'participantEmailingCampaign2' => static function (PlatformFixtures $fixtures): Generator {
        $participant = new Participant();

        yield $participant;
        $participant->setId(id: 'participantEmailingCampaign2');
        $participant->setFirstname(firstname: 'Émile');
        $participant->setLastname(lastname: 'Campanil');
        $participant->setEmail(email: 'emile.campanil@cap-collectif.com');
        $participant->setPhone(phone: '+3300000000');
        $participant->setZipCode(zipCode: '75010');
        $participant->setDateOfBirth(dateOfBirth: new DateTime(datetime: '2003-07-01'));
        $participant->setToken(token: 'fakeTokenEmileCampanil');
        $participant->setUser(user: null);
        $participant->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-14')));
        $participant->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'participantEmailingCampaign3' => static function (PlatformFixtures $fixtures): Generator {
        $participant = new Participant();

        yield $participant;
        $participant->setId(id: 'participantEmailingCampaign3');
        $participant->setFirstname(firstname: 'Émilie');
        $participant->setLastname(lastname: 'Compte-Panille');
        $participant->setEmail(email: 'emilie.compte-panille@cap-collectif.com');
        $participant->setPhone(phone: '+3300000000');
        $participant->setZipCode(zipCode: '75010');
        $participant->setDateOfBirth(dateOfBirth: new DateTime(datetime: '1997-07-01'));
        $participant->setToken(token: 'fakeTokenEmilieComptePanille');
        $participant->setUser(user: null);
        $participant->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-14')));
        $participant->setConsentInternalCommunication(consentInternalCommunication: true);
    };

    yield 'participantEmailingCampaign4' => static function (PlatformFixtures $fixtures): Generator {
        $participant = new Participant();

        yield $participant;
        $participant->setId(id: 'participantEmailingCampaign4');
        $participant->setFirstname(firstname: 'Amel');
        $participant->setLastname(lastname: 'Icampane');
        $participant->setEmail(email: 'amel.icampane@cap-collectif.com');
        $participant->setPhone(phone: '+3300000000');
        $participant->setZipCode(zipCode: '75010');
        $participant->setDateOfBirth(dateOfBirth: new DateTime(datetime: '1999-07-01'));
        $participant->setToken(token: 'fakeTokenAmelIcampane');
        $participant->setUser(user: null);
        $participant->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-14')));
    };

    foreach (range(start: 5, end: 7) as $i) {
        yield 'emailingParticipant' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $participant = new Participant();

            yield $participant;
            $participant->setId(id: 'emailingParticipant' . $i);
            $participant->setFirstname(firstname: 'Emailing');
            $participant->setLastname(lastname: 'Participant' . $i);
            $participant->setEmail(email: 'emailing.participant' . $i . '@fake-email.com');
            $participant->setPhone(phone: '+3300000000');
            $participant->setZipCode(zipCode: '75010');
            $participant->setDateOfBirth(dateOfBirth: new DateTime(datetime: '1999-07-01'));
            $participant->setToken(token: 'fakeTokenEmailingParticipant' . $i);
            $participant->setUser(user: null);
            $participant->setCreatedAt(createdAt: (new DateTime(datetime: '2024-01-14')));
            $participant->setConsentInternalCommunication(consentInternalCommunication: true);
        };
    }
})();
