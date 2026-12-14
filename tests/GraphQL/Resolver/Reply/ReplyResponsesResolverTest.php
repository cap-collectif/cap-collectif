<?php

namespace Capco\Tests\GraphQL\Resolver\Reply;

use Capco\Tests\ResponseVisibilityWebTestCase;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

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
final class ReplyResponsesResolverTest extends ResponseVisibilityWebTestCase
{
    /**
     * @dataProvider viewers
     *
     * @param list<string> $expected
     */
    public function testPrivateAndHiddenResponsesRespectTheViewer(string $kind, array $expected): void
    {
        $author = $this->account();
        $contribution = $this->contribution(type: 'Reply', author: $author);
        if ('author' === $kind) {
            $this->login(email: $author->getEmail());
        } elseif ('admin' === $kind) {
            $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
            $this->em->flush();
            $this->login(email: $admin->getEmail());
        } elseif ('other' === $kind) {
            $this->login(email: $this->account()->getEmail());
        }
        if (\in_array(needle: $kind, haystack: ['anonymous', 'other'], strict: true)) {
            $result = $this->graphql(query: 'query($id: ID!) { node(id: $id) { id } }', variables: ['id' => GlobalId::toGlobalId(type: 'Reply', id: $contribution->getId())]);
            self::assertNull($result['node']);

            return;
        }
        $this->assertVisibleResponses(type: 'Reply', id: $contribution->getId(), expected: $expected);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function viewers(): iterable
    {
        yield 'anonymous' => ['anonymous', []];

        yield 'unrelated account' => ['other', []];

        yield 'author' => ['author', ['Answer public', 'Answer private']];

        yield 'administrator' => ['admin', ['Answer public', 'Answer private', 'Answer hidden']];
    }
}
