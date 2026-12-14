<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateAnonymousVote;
use Capco\Tests\IdentityWebTestCase;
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
final class RemoveDebateAnonymousVoteMutationTest extends IdentityWebTestCase
{
    /** @dataProvider removals */
    public function testOnlyMatchingVotesInAnOpenDebateAreRemoved(string $kind, ?string $error): void
    {
        $debate = $this->em->getRepository(Debate::class)->findOneBy(criteria: []);
        $debate->getStep()->setTimeless(timeless: 'closed' !== $kind);
        if ('closed' === $kind) {
            $debate->getStep()->setEndAt(endAt: new \DateTime(datetime: '2000-01-01'));
        }
        $vote = (new DebateAnonymousVote())->setDebate(debate: $debate)->setType(type: 'FOR')->setToken(token: 'vote-' . bin2hex(string: random_bytes(length: 8)));
        $neighbor = (new DebateAnonymousVote())->setDebate(debate: $debate)->setType(type: 'AGAINST')->setToken(token: 'vote-' . bin2hex(string: random_bytes(length: 8)));
        $argument = (new DebateAnonymousArgument(debate: $debate))->setType(type: 'FOR')->setToken(token: 'argument-' . bin2hex(string: random_bytes(length: 8)))->setEmail(email: $this->uniqueEmail())->setBody(body: 'Associated argument');
        foreach ([$vote, $neighbor, $argument] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $voteId = $vote->getId();
        $neighborId = $neighbor->getId();
        $argumentId = $argument->getId();
        $hash = 'invalid' === $kind ? 'invalid' : base64_encode(string: 'FOR:' . ('not voted' === $kind ? 'missing-vote' : $vote->getToken()));
        $input = ['debateId' => GlobalId::toGlobalId(type: 'Debate', id: 'missing' === $kind ? 'missing' : $debate->getId()), 'hash' => $hash];
        if ('with argument' === $kind) {
            $input['argumentHash'] = base64_encode(string: 'FOR:' . $argument->getToken());
        }
        $result = $this->graphql(query: 'mutation($input: RemoveDebateAnonymousVoteInput!) { removeDebateAnonymousVote(input: $input) { errorCode deletedDebateAnonymousVoteId deletedDebateAnonymousArgumentId } }', variables: ['input' => $input])['removeDebateAnonymousVote'];
        self::assertSame($error, $result['errorCode']);
        self::assertSame(null === $error ? GlobalId::toGlobalId(type: 'DebateAnonymousVote', id: $voteId) : null, $result['deletedDebateAnonymousVoteId']);
        self::assertSame('with argument' === $kind ? GlobalId::toGlobalId(type: 'DebateArgument', id: $argumentId) : null, $result['deletedDebateAnonymousArgumentId']);
        $this->em->clear();
        self::assertSame(null === $error, null === $this->em->find(className: DebateAnonymousVote::class, id: $voteId));
        self::assertSame('with argument' === $kind, null === $this->em->find(className: DebateAnonymousArgument::class, id: $argumentId));
        self::assertNotNull($this->em->find(className: DebateAnonymousVote::class, id: $neighborId));
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function removals(): iterable
    {
        yield 'vote only' => ['vote', null];

        yield 'vote and associated argument' => ['with argument', null];

        yield 'missing debate' => ['missing', 'UNKNOWN_DEBATE'];

        yield 'not voted' => ['not voted', 'NOT_VOTED'];

        yield 'invalid hash' => ['invalid', 'INVALID_HASH'];

        yield 'closed debate' => ['closed', 'CLOSED_DEBATE'];
    }
}
