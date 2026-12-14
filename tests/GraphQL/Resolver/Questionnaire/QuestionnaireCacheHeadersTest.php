<?php

namespace Capco\Tests\GraphQL\Resolver\Questionnaire;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\Tests\IdentityWebTestCase;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\BrowserKit\Cookie;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises actual HTTP headers for private replies accessed with the legacy participant cookie.
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class QuestionnaireCacheHeadersTest extends IdentityWebTestCase
{
    public function testLegacyCookieReturnsPrivateDataWithAnonymousCacheHeader(): void
    {
        $owner = $this->account();
        $questionnaire = (new Questionnaire())->setTitle(title: 'Private cache test')->setOwner(owner: $owner);
        $participant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 16)));
        $reply = (new Reply())->setQuestionnaire(questionnaire: $questionnaire)->setParticipant(participant: $participant);
        $question = (new SimpleQuestion())->setTitle(title: 'Secret')->setType(type: 0);
        $response = (new ValueResponse())->setQuestion(question: $question)->setReply(reply: $reply)->setValue('SYNTHETIC_PRIVATE_REPLY');
        foreach ([$questionnaire, $participant, $reply, $question, $response] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $cookie = base64_encode(string: json_encode(value: [GlobalId::toGlobalId(type: 'Questionnaire', id: $questionnaire->getId()) => [['replyId' => GlobalId::toGlobalId(type: 'Reply', id: $reply->getId()), 'token' => $participant->getToken()]]], flags: \JSON_THROW_ON_ERROR));
        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoAnonReply', value: $cookie, expires: null, path: '/', domain: 'projet.lesecologistes.fr'));
        $this->browser->request(method: 'POST', uri: 'https://projet.lesecologistes.fr/graphql/internal', parameters: [], files: [], server: ['HTTP_HOST' => 'projet.lesecologistes.fr', 'CONTENT_TYPE' => 'application/json'], content: json_encode(value: ['query' => 'query($id:ID!){node(id:$id){...on ValueResponse{value}}}', 'variables' => ['id' => GlobalId::toGlobalId(type: 'ValueResponse', id: $response->getId())]], flags: \JSON_THROW_ON_ERROR));
        $http = $this->browser->getResponse();
        self::assertResponseStatusCodeSame(expectedCode: 200);
        $result = json_decode(json: (string) $http->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('SYNTHETIC_PRIVATE_REPLY', $result['data']['node']['value'] ?? null, json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
        self::assertSame('0', $http->headers->get(key: 'X-User-Logged-In'));
        self::assertTrue($http->headers->hasCacheControlDirective(key: 'no-store'));
    }
}
