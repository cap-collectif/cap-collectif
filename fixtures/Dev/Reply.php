<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'reply1' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'reply1');
        $reply->setAuthor(author: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $reply->setDraft(draft: false);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2016-03-01');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'reply2' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'reply2');
        $reply->setDraft(draft: false);
        $reply->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2016-03-02');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-02'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-02'));
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'reply3' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'reply3');
        $reply->setDraft(draft: false);
        $reply->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire2', class: Questionnaire::class));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-03'));
        $publishedAt = new DateTime(datetime: '2016-03-03');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-03'));
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'reply4' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'reply4');
        $reply->setDraft(draft: false);
        $reply->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire3', class: Questionnaire::class));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-04'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-04'));
        $publishedAt = new DateTime(datetime: '2016-03-04');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'reply5' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'reply5');
        $reply->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-05'));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-05'));
        $reply->setDraft(draft: true);
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-05'));
    };

    yield 'reply6' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'reply6');
        $reply->setDraft(draft: false);
        $reply->setAuthor(author: $fixtures->getReference(name: 'user_updating_email', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2016-03-06');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-06'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-06'));
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    foreach (range(start: 1, end: 15) as $i) {
        yield 'replyTagCloud' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $reply = new Reply();

            yield $reply;
            $reply->setId(id: 'tagCloudReply' . $i);
            $reply->setDraft(draft: false);
            $reply->setAuthor(author: $fixtures->getReference(name: 'user150', class: User::class));
            $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
            $publishedAt = new DateTime(datetime: '2020-01-12');
            $reply->setPublishedAt(publishedAt: $publishedAt);
            $reply->setCreatedAt(createdAt: new DateTime(datetime: '2020-01-12'));
            $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2020-02-12'));
            $reply->setUndraftAt(undraftAt: $publishedAt);
        };
    }

    yield 'reply7' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'reply7');
        $reply->setDraft(draft: false);
        $reply->setAuthor(author: $fixtures->getReference(name: 'user_not_confirmed', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $createdAt = new DateTime(datetime: '2016-03-07');
        $reply->setCreatedAt(createdAt: $createdAt);
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-07'));
        $reply->setUndraftAt(undraftAt: $createdAt);
    };

    yield 'reply8' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'reply8');
        $reply->setDraft(draft: false);
        $reply->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire10', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2016-03-08');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-08'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-08'));
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'reply9' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'reply9');
        $reply->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $reply->setDraft(draft: true);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2016-03-22');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-05'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-20'));
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'replyPrivate' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyPrivate');
        $reply->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $reply->setDraft(draft: false);
        $reply->setPrivate(private: true);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2019-03-20');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-20'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-20'));
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'replyUnpublished' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyUnpublished');
        $reply->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $reply->setDraft(draft: false);
        $reply->setPrivate(private: false);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-20'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-20'));
    };

    yield 'replyUnpublishedAndDraft' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyUnpublishedAndDraft');
        $reply->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $reply->setDraft(draft: true);
        $reply->setPrivate(private: false);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-20'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-20'));
    };

    yield 'replyAdmin' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyAdmin');
        $reply->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $reply->setDraft(draft: false);
        $reply->setPrivate(private: true);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireAdmin', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2019-03-20');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-20'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-20'));
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    yield 'replyGroup' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyGroup');
        $reply->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $reply->setDraft(draft: false);
        $reply->setPrivate(private: true);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireGroup', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2019-03-20');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2019-03-20'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2019-03-20'));
        $reply->setUndraftAt(undraftAt: $publishedAt);
    };

    foreach (range(start: 1, end: 7) as $i) {
        yield 'replyExport' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $reply = new Reply();

            yield $reply;
            $reply->setId(id: 'replyExport' . $i);
            $reply->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
            $reply->setDraft(draft: false);
            $reply->setPrivate(private: true);
            $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireExport', class: Questionnaire::class));
            $createdAt = new DateTime(datetime: '2020-03-20');
            $reply->setCreatedAt(createdAt: $createdAt);
            $reply->setPublishedAt(publishedAt: $createdAt);
            $reply->setUpdatedAt(updatedAt: $createdAt);
        };
    }

    foreach (range(start: 6, end: 20) as $i) {
        yield 'replyMajority' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $reply = new Reply();

            yield $reply;
            $reply->setId(id: 'replyMajority' . $i);
            $reply->setDraft(draft: false);
            $reply->setAuthor(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
            $publishedAt = new DateTime(datetime: '2016-03-02');
            $reply->setPublishedAt(publishedAt: $publishedAt);
            $reply->setCreatedAt(createdAt: $publishedAt);
            $reply->setUpdatedAt(updatedAt: $publishedAt);
        };
    }

    yield 'replyQuestionnaireAnonPOwner' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyQuestionnaireAnonPOwner');
        $reply->setDraft(draft: false);
        $reply->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireProjectOwnerAnonymous', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2016-03-02');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: $publishedAt);
        $reply->setUpdatedAt(updatedAt: $publishedAt);
    };

    yield 'replyAnonQuestionnaireAnonPOwner' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyAnonQuestionnaireAnonPOwner');
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireProjectOwnerAnonymous', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2018-03-01'));
        $reply->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
    };

    yield 'replyQuestionnaireAnon' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyQuestionnaireAnon');
        $reply->setDraft(draft: false);
        $reply->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireAnonymous', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2016-03-02');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: $publishedAt);
        $reply->setUpdatedAt(updatedAt: $publishedAt);
    };

    yield 'replyQuestionnaireAnonDraft' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyQuestionnaireAnonDraft');
        $reply->setDraft(draft: true);
        $reply->setAuthor(author: $fixtures->getReference(name: 'user10', class: User::class));
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireAnonymous', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2016-03-02');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: $publishedAt);
        $reply->setUpdatedAt(updatedAt: $publishedAt);
    };

    yield 'replyAnonymous1' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyAnonymous1');
        $reply->setDraft(draft: false);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireAnonymous', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $reply->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
    };

    yield 'replyAnonymous1bis' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyAnonymous1bis');
        $reply->setDraft(draft: false);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireAnonymous', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $reply->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
    };

    yield 'replyAnonymous2' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyAnonymous2');
        $reply->setDraft(draft: false);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireAnonymous', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2017-03-01'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2017-03-01'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-03-01'));
        $reply->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
    };

    yield 'replyAnonymousDraft' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyAnonymousDraft');
        $reply->setDraft(draft: true);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireAnonymous', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2017-03-01'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2017-03-01'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2017-03-01'));
        $reply->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
    };

    yield 'replyQuestionnaireOrga' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyQuestionnaireOrga');
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireOrga', class: Questionnaire::class));
        $publishedAt = new DateTime(datetime: '2022-09-12');
        $reply->setPublishedAt(publishedAt: $publishedAt);
        $reply->setCreatedAt(createdAt: $publishedAt);
        $reply->setUpdatedAt(updatedAt: $publishedAt);
        $reply->setParticipant(participant: $fixtures->getReference(name: 'participant1', class: Participant::class));
    };

    yield 'replyEmailingCampaign1' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyEmailingCampaign1');
        $reply->setDraft(draft: false);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEmailingCampaign', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setAuthor(author: $fixtures->getReference(name: 'emailingUser20', class: User::class));
    };

    yield 'replyEmailingCampaign2' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyEmailingCampaign2');
        $reply->setDraft(draft: false);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEmailingCampaign', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setAuthor(author: $fixtures->getReference(name: 'emailingUser21', class: User::class));
    };

    yield 'replyEmailingCampaign3' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyEmailingCampaign3');
        $reply->setDraft(draft: true);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEmailingCampaign', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setAuthor(author: $fixtures->getReference(name: 'emailingUser22', class: User::class));
    };

    yield 'replyEmailingCampaign4' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyEmailingCampaign4');
        $reply->setDraft(draft: false);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEmailingCampaign', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setParticipant(participant: $fixtures->getReference(name: 'participantEmailingCampaign3', class: Participant::class));
    };

    yield 'replyEmailingCampaign5' => static function (PlatformFixtures $fixtures): Generator {
        $reply = new Reply();

        yield $reply;
        $reply->setId(id: 'replyEmailingCampaign5');
        $reply->setDraft(draft: true);
        $reply->setQuestionnaire(questionnaire: $fixtures->getReference(name: 'questionnaireEmailingCampaign', class: Questionnaire::class));
        $reply->setPublishedAt(publishedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10'));
        $reply->setUpdatedAt(updatedAt: new DateTime(datetime: '2025-07-10'));
        $reply->setParticipant(participant: $fixtures->getReference(name: 'participantEmailingCampaign4', class: Participant::class));
    };
})();
