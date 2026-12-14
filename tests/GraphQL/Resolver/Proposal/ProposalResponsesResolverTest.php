<?php

namespace Capco\Tests\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalyst;
use Capco\Tests\ResponseVisibilityWebTestCase;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\BrowserKit\Cookie;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class ProposalResponsesResolverTest extends ResponseVisibilityWebTestCase
{
    /**
     * @dataProvider viewers
     *
     * @param list<string> $expected
     */
    public function testPrivateAndHiddenResponsesRespectTheViewer(string $kind, array $expected): void
    {
        $author = $this->account();
        $contribution = $this->contribution(type: 'Proposal', author: $author);
        self::assertInstanceOf(Proposal::class, $contribution);
        if ('author' === $kind) {
            $this->login(email: $author->getEmail());
        } elseif ('admin' === $kind) {
            $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
            $this->em->flush();
            $this->login(email: $admin->getEmail());
        } elseif ('analyst' === $kind) {
            $analyst = $this->account();
            $assignment = new ProposalAnalyst(proposal: $contribution, analyst: $analyst);
            $contribution->addProposalAnalyst(proposalAnalyst: $assignment);
            $this->em->persist($assignment);
            $this->em->flush();
            $this->login(email: $analyst->getEmail());
        } elseif ('other' === $kind) {
            $this->login(email: $this->account()->getEmail());
        }
        $this->assertVisibleResponses(type: 'Proposal', id: $contribution->getId(), expected: $expected);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function viewers(): iterable
    {
        yield 'anonymous' => ['anonymous', ['Answer public']];

        yield 'unrelated account' => ['other', ['Answer public']];

        yield 'author' => ['author', ['Answer public', 'Answer private']];

        yield 'assigned analyst' => ['analyst', ['Answer public', 'Answer private', 'Answer hidden']];

        yield 'administrator' => ['admin', ['Answer public', 'Answer private', 'Answer hidden']];
    }

    /**
     * @dataProvider participantTokens
     *
     * @param list<string> $expected
     */
    public function testParticipantCookieExposesOnlyItsAuthorsPrivateResponses(string $kind, array $expected): void
    {
        $proposal = $this->contribution(type: 'Proposal', author: $this->account());
        $author = (new Participant())->setToken(token: 'participant-' . bin2hex(string: random_bytes(length: 8)));
        $other = (new Participant())->setToken(token: 'participant-' . bin2hex(string: random_bytes(length: 8)));
        $proposal->setAuthor(author: null)->setParticipant(participant: $author);
        $this->em->persist($author);
        $this->em->persist($other);
        $this->em->flush();
        if ('missing' !== $kind) {
            $token = 'author' === $kind ? $author->getToken() : ('other' === $kind ? $other->getToken() : 'invalid');
            $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: $token));
        }
        if ('invalid' === $kind) {
            $this->browser->jsonRequest(method: 'POST', uri: '/graphql/internal', parameters: [
                'query' => 'query($id: ID!) { node(id: $id) { ... on Proposal { responses { ... on ValueResponse { value } } } } }',
                'variables' => ['id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId())],
            ]);
            self::assertResponseStatusCodeSame(expectedCode: 401);
            $body = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
            self::assertSame('INVALID_PARTICIPANT_COOKIE', $body['errors'][0]['extensions']['code']);
            self::assertArrayNotHasKey('data', $body);

            return;
        }
        $this->assertVisibleResponses(type: 'Proposal', id: $proposal->getId(), expected: $expected);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function participantTokens(): iterable
    {
        yield 'author token' => ['author', ['Answer public', 'Answer private']];

        yield 'another participant' => ['other', ['Answer public']];

        yield 'invalid token' => ['invalid', []];

        yield 'missing token' => ['missing', ['Answer public']];
    }
}
