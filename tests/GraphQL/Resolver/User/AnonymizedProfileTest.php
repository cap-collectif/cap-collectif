<?php

namespace Capco\Tests\GraphQL\Resolver\User;

use Capco\AppBundle\Entity\Participant;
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
 * @phpunit-reason Checks the public GraphQL name, avatar and profile link with real persisted accounts over HTTP.
 */
final class AnonymizedProfileTest extends IdentityWebTestCase
{
    /** @dataProvider anonymizedAccounts */
    public function testAnonymizedAccountsHaveANeutralPublicIdentity(bool $deleted, bool $anonymized): void
    {
        $user = $this->account()->setUsername(username: 'global.user.anonymized');
        if ($deleted) {
            $user->setDeletedAccountAt(date: new \DateTime(datetime: '2020-01-01'));
        }
        if ($anonymized) {
            $user->setAnonymizedAt(anonymizedAt: new \DateTime(datetime: '2020-01-01'));
        }
        $this->em->flush();
        $this->em->clear();

        $result = $this->graphql(
            query: 'query($id:ID!){node(id:$id){...on Contributor{isAnonymized} ...on User{username displayName avatarUrl url}}}',
            variables: ['id' => GlobalId::toGlobalId(type: 'User', id: $user->getId())]
        );

        self::assertSame([
            'isAnonymized' => true,
            'username' => 'global.user.anonymized',
            'displayName' => 'global.user.anonymized',
            'avatarUrl' => '/svg/anonymized-profile.svg',
            'url' => '',
        ], $result['node']);
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function anonymizedAccounts(): iterable
    {
        yield 'manually deleted or API anonymized' => [true, false];

        yield 'anonymization timestamp only' => [false, true];

        yield 'both timestamps' => [true, true];
    }

    public function testAnAccountWithoutAUsernameKeepsANullUsernameAndAFallbackDisplayName(): void
    {
        $user = $this->account()->setUsername(username: null);
        $this->em->flush();
        $this->em->clear();

        $result = $this->graphql(
            query: 'query($id:ID!){node(id:$id){...on User{username displayName}}}',
            variables: ['id' => GlobalId::toGlobalId(type: 'User', id: $user->getId())]
        );

        self::assertSame(['username' => null, 'displayName' => 'Utilisateur sans nom'], $result['node']);
    }

    /** @dataProvider activeAccountNames */
    public function testActiveAccountsRetainTheirPublicIdentity(string $username): void
    {
        $user = $this->account()->setUsername(username: $username);
        $this->em->flush();

        $result = $this->graphql(
            query: 'query($id:ID!){node(id:$id){...on User{username displayName avatarUrl url isAnonymized}}}',
            variables: ['id' => GlobalId::toGlobalId(type: 'User', id: $user->getId())]
        );

        self::assertSame($username, $result['node']['username']);
        self::assertSame($username, $result['node']['displayName']);
        self::assertFalse($result['node']['isAnonymized']);
        self::assertNull($result['node']['avatarUrl']);
        self::assertStringContainsString('/profile/', $result['node']['url']);
    }

    /** @return iterable<string, array{string}> */
    public static function activeAccountNames(): iterable
    {
        yield 'ordinary name' => ['Active author'];

        yield 'anonymized label without markers' => ['global.user.anonymized'];
    }

    /** @dataProvider participantStates */
    public function testParticipantStatusUsesItsAnonymizationTimestamp(?string $username, bool $anonymized): void
    {
        $participant = (new Participant())->setToken(token: bin2hex(string: random_bytes(length: 24)))->setUsername(username: $username);
        if ($anonymized) {
            $participant->setAnonymizedAt(anonymizedAt: new \DateTime(datetime: '2020-01-01'));
        }
        $this->em->persist($participant);
        $this->em->flush();
        $this->em->clear();

        $result = $this->graphql(
            query: 'query($id:ID!){node(id:$id){...on Contributor{isAnonymized avatarUrl}}}',
            variables: ['id' => GlobalId::toGlobalId(type: 'Contributor', id: $participant->getId())]
        );

        self::assertSame([
            'isAnonymized' => $anonymized,
            'avatarUrl' => $anonymized ? '/svg/anonymized-profile.svg' : null,
        ], $result['node']);
    }

    /** @return iterable<string, array{?string, bool}> */
    public static function participantStates(): iterable
    {
        yield 'active participant' => ['Alice', false];

        yield 'anonymized label without a marker' => ['global.user.anonymized', false];

        yield 'anonymized participant without a name' => [null, true];

        yield 'anonymized participant with a legacy label' => ['Participant supprimé', true];
    }
}
