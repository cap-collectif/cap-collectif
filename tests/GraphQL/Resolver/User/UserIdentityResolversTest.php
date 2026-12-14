<?php

namespace Capco\Tests\GraphQL\Resolver\User;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\GraphQL\Resolver\User\UserDisableNotificationsUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserLoginAndShowDataUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserRegistrationConfirmationUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserResettingPasswordUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserShowNotificationsPreferencesUrlResolver;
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
final class UserIdentityResolversTest extends ResponseVisibilityWebTestCase
{
    public function testTheGeneratedRegistrationLinkConfirmsItsAccount(): void
    {
        $user = $this->account()->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $this->em->flush();
        $id = $user->getId();
        $this->browser->request(method: 'GET', uri: '/health-check');
        $url = self::getContainer()->get(id: UserRegistrationConfirmationUrlResolver::class)($user);
        $this->browser->request(method: 'GET', uri: $url);
        self::assertTrue($this->browser->getResponse()->isRedirection());
        self::assertTrue($this->reload(id: $id)->isEmailConfirmed());
        $this->assertViewer(authenticated: true, userId: $id);
        self::assertNull(self::getContainer()->get(id: UserRegistrationConfirmationUrlResolver::class)($this->reload(id: $id)));
    }

    /**
     * @dataProvider responseViewers
     *
     * @param list<string> $expectedTitles
     */
    public function testResponsesExposeOnlyTheAnswersVisibleToTheViewer(string $viewer, array $expectedTitles): void
    {
        $author = $this->account();
        $this->contribution(type: 'Proposal', author: $author);
        if ('author' === $viewer) {
            $this->login(email: $author->getEmail());
        } elseif ('other' === $viewer) {
            $this->login(email: $this->account()->getEmail());
        }
        $this->em->clear();
        $result = $this->graphql(query: 'query($id: ID!) { node(id: $id) { ... on User { responses { edges { node { question { title } } } } } } }', variables: ['id' => GlobalId::toGlobalId(type: 'User', id: $author->getId())]);
        $transform = static fn (array $edge): string => $edge['node']['question']['title'];

        $titles = [];

        foreach ($result['node']['responses']['edges'] as $key => $edge) {
            $titles[$key] = $transform(edge: $edge);
        }
        self::assertSame($expectedTitles, $titles);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function responseViewers(): iterable
    {
        yield 'anonymous viewer' => ['anonymous', ['Visibility public']];

        yield 'unrelated account' => ['other', ['Visibility public']];

        yield 'author sees private but not hidden answers' => ['author', ['Visibility public', 'Visibility private']];
    }

    public function testTheGeneratedUnsubscribeLinkDisablesOnlyTheRequestedAccountsNotifications(): void
    {
        $user = $this->account();
        $other = $this->account();
        $id = $user->getId();
        $otherId = $other->getId();
        $this->login(email: $user->getEmail());
        $user = $this->reload(id: $id);
        $url = self::getContainer()->get(id: UserDisableNotificationsUrlResolver::class)($user);
        $this->browser->request(method: 'GET', uri: $url);
        self::assertSame('/profile/edit-profile?%23=notifications', $this->browser->getResponse()->headers->get(key: 'Location'));
        self::assertFalse($this->reload(id: $id)->getNotificationsConfiguration()->isOnProposalCommentMail());
        self::assertTrue($this->reload(id: $otherId)->getNotificationsConfiguration()->isOnProposalCommentMail());
    }

    public function testTheArchiveLinkAuthenticatesItsAccountAndOpensTheExportSection(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $this->browser->request(method: 'GET', uri: '/health-check');
        $url = self::getContainer()->get(id: UserLoginAndShowDataUrlResolver::class)($user);
        $this->browser->request(method: 'GET', uri: $url);
        self::assertSame('/profile/edit-profile?%23=export', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->assertViewer(authenticated: true, userId: $id);
    }

    public function testTheNotificationPreferencesLinkOpensTheEditableProfile(): void
    {
        $this->login(email: $this->account()->getEmail());
        $this->setFeature(feature: 'server_side_rendering', enabled: false);
        $url = self::getContainer()->get(id: UserShowNotificationsPreferencesUrlResolver::class)();
        parse_str(string: (string) parse_url(url: (string) $url, component: \PHP_URL_QUERY), result: $parameters);
        self::assertSame('notifications', $parameters['#']);
        $this->browser->request(method: 'GET', uri: $url);
        self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        self::assertStringContainsString('EditProfileApp', (string) $this->browser->getResponse()->getContent());
    }

    public function testThePasswordResetLinkOpensTheFormForItsResetToken(): void
    {
        $user = $this->account()->setResetPasswordToken(token: 'reset-token-' . bin2hex(string: random_bytes(length: 8)));
        $user->setPasswordRequestedAt(passwordRequestedAt: new \DateTime());
        $this->em->flush();
        $this->setFeature(feature: 'server_side_rendering', enabled: false);
        $url = self::getContainer()->get(id: UserResettingPasswordUrlResolver::class)($user);
        $this->browser->request(method: 'GET', uri: $url);
        self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        self::assertStringContainsString($user->getResetPasswordToken(), (string) $this->browser->getResponse()->getContent());
    }

    /**
     * @dataProvider postQueries
     *
     * @param list<string> $expectedTitles
     */
    public function testThePostsConnectionSearchesAndPaginatesOnlyTheRequestedOwnersPosts(string $arguments, array $expectedTitles, int $total, bool $hasNextPage): void
    {
        $author = $this->account();
        $otherAuthor = $this->account();
        foreach ([
            ['Earlier matching article', $author, '2020-01-01'],
            ['Later matching article', $author, '2020-01-03'],
            ['Unrelated article', $author, '2020-01-02'],
            ['Another owners matching article', $otherAuthor, '2020-01-04'],
        ] as [$title, $owner, $date]) {
            $post = (new Post())->setTitle(title: $title)->setBody(body: $title)->setOwner(owner: $owner)->setCreator(creator: $owner)->setIsPublished(isPublished: true)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'));
            $post->mergeNewTranslations();
            $this->em->persist($post);
            $this->em->flush();
            $post->setUpdatedAt(updatedAt: new \DateTime(datetime: $date));
            $this->em->flush();
            $this->indexForSearch(class: Post::class, id: $post->getId());
        }
        $this->em->clear();

        $result = $this->graphql(query: 'query($id: ID!) { node(id: $id) { ... on User { posts' . $arguments . ' { totalCount pageInfo { hasNextPage } edges { node { title } } } } } }', variables: ['id' => GlobalId::toGlobalId(type: 'User', id: $author->getId())]);

        self::assertSame($total, $result['node']['posts']['totalCount']);
        self::assertSame($expectedTitles, array_column(array: array_column(array: $result['node']['posts']['edges'], column_key: 'node'), column_key: 'title'));
        self::assertSame($hasNextPage, $result['node']['posts']['pageInfo']['hasNextPage']);
    }

    /** @return iterable<string, array{string, list<string>, int, bool}> */
    public static function postQueries(): iterable
    {
        yield 'search and ascending order' => ['(first: 100, affiliations: [OWNER], query: "matching", orderBy: {field: UPDATED_AT, direction: ASC})', ['Earlier matching article', 'Later matching article'], 2, false];

        yield 'default descending order and pagination' => ['(first: 1, affiliations: [OWNER])', ['Later matching article'], 3, true];

        yield 'no matching post' => ['(first: 100, affiliations: [OWNER], query: "absentword")', [], 0, false];
    }
}
