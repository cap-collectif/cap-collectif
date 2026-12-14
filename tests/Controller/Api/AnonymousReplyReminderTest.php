<?php

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\Tests\UserBundle\Functional\AccountWebTestCase;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\BrowserKit\Cookie;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises persisted reminder state over GraphQL with isolated indexing and messaging.
 */
final class AnonymousReplyReminderTest extends AccountWebTestCase
{
    /** @dataProvider replyEdits */
    public function testOnlyAnEffectiveReplyEditRestartsTheReminderCycle(string $original, string $submitted, bool $restarted): void
    {
        $reply = $this->em->find(className: Reply::class, id: 'replyAnonymous1');
        self::assertInstanceOf(Reply::class, $reply);
        $participant = $reply->getParticipant();
        self::assertInstanceOf(Participant::class, $participant);
        $participantId = $participant->getId();
        $step = $reply->getStep();
        self::assertNotNull($step);
        $step->getRequirements()->clear();

        $response = $reply->getResponses()->first();
        self::assertInstanceOf(ValueResponse::class, $response);
        $response->setValue(value: $original);
        $activity = new \DateTime(datetime: '2020-01-01 12:00:00');
        $reminder = new \DateTime(datetime: '2021-01-01 12:00:00');
        $participant->setLastContributedAt(lastContributedAt: $activity);
        $participant->setAnonymizationReminderEmailSentAt(anonymizationReminderEmailSentAt: $reminder);
        $this->em->flush();

        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: base64_encode(string: $participant->getToken()), expires: null, path: '/', domain: 'capco.test', secure: true));
        $data = $this->graphql(
            query: 'mutation($input: UpdateAnonymousReplyInput!) { updateAnonymousReply(input: $input) { reply { id } } }',
            variables: ['input' => [
                'replyId' => GlobalId::toGlobalId(type: 'Reply', id: $reply->getId()),
                'responses' => [['question' => GlobalId::toGlobalId(type: 'Question', id: '1403'), 'value' => $submitted]],
            ]]
        );
        self::assertNotNull($data['updateAnonymousReply']['reply']);

        $this->em->clear();
        $participant = $this->em->find(className: Participant::class, id: $participantId);
        self::assertInstanceOf(Participant::class, $participant);
        if ($restarted) {
            self::assertNotNull($participant->getLastContributedAt());
            self::assertGreaterThan($activity, $participant->getLastContributedAt());
            self::assertNull($participant->getAnonymizationReminderEmailSentAt());
        } else {
            self::assertEquals($activity, $participant->getLastContributedAt());
            self::assertEquals($reminder, $participant->getAnonymizationReminderEmailSentAt());
        }
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function replyEdits(): iterable
    {
        yield 'same answer' => ['bien', 'bien', false];

        yield 'changed answer' => ['bien', 'très bien', true];

        yield 'reordered object keys' => [
            '{"labels":["Oui"],"other":null}',
            '{"other":null,"labels":["Oui"]}',
            false,
        ];

        yield 'reordered list entries' => [
            '{"labels":["Oui","Non"],"other":null}',
            '{"labels":["Non","Oui"],"other":null}',
            true,
        ];

        yield 'reordered numeric-looking object keys' => [
            '{"01":"alpha","1":"beta"}',
            '{"1":"beta","01":"alpha"}',
            false,
        ];
    }
}
