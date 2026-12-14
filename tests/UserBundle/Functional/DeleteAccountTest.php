<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Functional;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventComment;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Security\Http\Logout\Handler\FranceConnectLogoutHandler;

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
 * @phpunit-reason Exercises account deletion through HTTP, including CSRF refusal, persisted content and FranceConnect logout, with SQL rollback and session cleanup.
 */
final class DeleteAccountTest extends IdentityWebTestCase
{
    /** @dataProvider rejectedRequests */
    public function testRejectedRequestsLeaveTheAccountAndSessionUnchanged(string $method, string $bodyToken, bool $queryToken, int $status): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->browser->loginUser(user: $user, firewallContext: 'main');
        $token = $this->csrfToken();
        $url = '/profile/deleteAccount/SOFT' . ($queryToken ? '?csrfToken=' . urlencode(string: $token) : '');
        $body = '' === $bodyToken ? [] : ['csrfToken' => 'valid' === $bodyToken ? $token : 'invalid-token'];

        $this->browser->request(method: $method, uri: $url, parameters: $body);

        self::assertSame($status, $this->browser->getResponse()->getStatusCode());
        self::assertSame($email, $this->reload(id: $id)->getEmail());
        self::assertNull($this->reload(id: $id)->getDeletedAccountAt());
        self::assertSame([], $this->messages);
        $this->assertViewer(authenticated: true, userId: $id);
    }

    /** @return iterable<string, array{string, string, bool, int}> */
    public static function rejectedRequests(): iterable
    {
        yield 'GET with a valid query token' => ['GET', '', true, 404];

        yield 'HEAD with a valid query token' => ['HEAD', '', true, 404];

        yield 'POST without a token' => ['POST', '', false, 403];

        yield 'POST with an invalid body token' => ['POST', 'invalid', false, 403];

        yield 'POST with a valid token only in the query' => ['POST', '', true, 403];

        yield 'POST with an invalid body token and a valid query token' => ['POST', 'invalid', true, 403];
    }

    public function testAnonymousPostCannotDeleteAnAccount(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();

        $this->browser->request(method: 'POST', uri: '/profile/deleteAccount/SOFT', parameters: ['csrfToken' => 'invalid-token']);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('https://capco.test/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->assertViewer(authenticated: false);
        self::assertSame($email, $this->reload(id: $id)->getEmail());
        self::assertNull($this->reload(id: $id)->getDeletedAccountAt());
        self::assertSame([], $this->messages);
    }

    /** @dataProvider deletionModes */
    public function testValidPostAnonymizesOnlyTheViewerAndAppliesTheChosenContentPolicy(string $mode): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $neighbor = $this->account();
        $neighborId = $neighbor->getId();
        $neighborEmail = $neighbor->getEmail();
        // This existing event supplies the shared discussion; both comments belong to this scenario.
        $event = $this->em->find(className: Event::class, id: 'event1');
        self::assertInstanceOf(Event::class, $event);
        $comment = (new EventComment())->setEvent(Event: $event)->setAuthor(author: $user)->setBody(body: 'My contribution');
        $neighborComment = (new EventComment())->setEvent(Event: $event)->setAuthor(author: $neighbor)->setBody(body: 'Another contribution');
        $this->em->persist($comment);
        $this->em->persist($neighborComment);
        $this->em->flush();
        $commentId = $comment->getId();
        $neighborCommentId = $neighborComment->getId();
        $this->browser->loginUser(user: $this->reload(id: $id), firewallContext: 'main');
        $token = $this->csrfToken();

        $this->browser->request(method: 'POST', uri: '/profile/deleteAccount/' . $mode, parameters: ['csrfToken' => $token]);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('https://capco.test/?deleteType=' . $mode, $this->browser->getResponse()->headers->get(key: 'Location'));
        self::assertNull($this->reload(id: $id)->getEmail());
        self::assertNotNull($this->reload(id: $id)->getDeletedAccountAt());
        self::assertSame($neighborEmail, $this->reload(id: $neighborId)->getEmail());
        self::assertNull($this->reload(id: $neighborId)->getDeletedAccountAt());
        $persistedComment = $this->em->find(className: EventComment::class, id: $commentId);
        if ('SOFT' === $mode) {
            self::assertInstanceOf(EventComment::class, $persistedComment);
            self::assertSame('My contribution', $persistedComment->getBody());
        } else {
            self::assertNull($persistedComment);
        }
        $persistedNeighborComment = $this->em->find(className: EventComment::class, id: $neighborCommentId);
        self::assertInstanceOf(EventComment::class, $persistedNeighborComment);
        self::assertSame('Another contribution', $persistedNeighborComment->getBody());
        self::assertContains(['type' => 'sendinblue', 'body' => ['method' => 'deleteUserFromSendInBlue', 'args' => ['email' => $email]]], $this->messages);
        $this->assertViewer(authenticated: false);
    }

    /** @return iterable<string, array{string}> */
    public static function deletionModes(): iterable
    {
        yield 'account anonymization' => ['SOFT'];

        yield 'account anonymization with content erasure' => ['HARD'];
    }

    /** @dataProvider franceConnectSessions */
    public function testValidPostPreservesFranceConnectLogout(string $mode, bool $sessionOnly): void
    {
        $user = $this->account();
        $id = $user->getId();
        if (!$sessionOnly) {
            $user->setFranceConnectIdToken(franceConnectIdToken: 'deletion-id-token');
            $this->em->flush();
        }
        $this->browser->loginUser(user: $user, firewallContext: 'main');
        $token = $this->csrfToken();
        if ($sessionOnly) {
            $session = $this->browser->getRequest()->getSession();
            $session->set(name: FranceConnectLogoutHandler::SESSION_LOGOUT_REQUIRED_KEY, value: true);
            $session->set(name: FranceConnectLogoutHandler::SESSION_ID_TOKEN_KEY, value: 'deletion-id-token');
            $session->save();
        }

        $this->browser->request(method: 'POST', uri: '/profile/deleteAccount/' . $mode, parameters: ['csrfToken' => $token]);

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $location = $this->browser->getResponse()->headers->get(key: 'Location');
        self::assertNotNull($location);
        $logoutUrl = self::getContainer()->get(id: 'hwi_oauth.resource_owner.franceconnect')->getOption('logout_url');
        self::assertStringStartsWith($logoutUrl . '?', $location);
        parse_str(string: (string) parse_url(url: $location, component: \PHP_URL_QUERY), result: $parameters);
        self::assertSame('deletion-id-token', $parameters['id_token_hint']);
        self::assertSame('https://capco.test/', $parameters['post_logout_redirect_uri']);
        $session = $this->browser->getRequest()->getSession();
        self::assertSame('https://capco.test/?deleteType=' . $mode, $session->get(name: FranceConnectLogoutHandler::SESSION_AFTER_LOGOUT_REDIRECT_URL_KEY));
        self::assertFalse($session->has(name: FranceConnectLogoutHandler::SESSION_LOGOUT_REQUIRED_KEY));
        self::assertFalse($session->has(name: FranceConnectLogoutHandler::SESSION_ID_TOKEN_KEY));
        self::assertNotNull($this->reload(id: $id)->getDeletedAccountAt());
        $this->assertViewer(authenticated: false);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function franceConnectSessions(): iterable
    {
        foreach (['SOFT', 'HARD'] as $mode) {
            yield $mode . ' with stored account token' => [$mode, false];

            yield $mode . ' with session-only token' => [$mode, true];
        }
    }

    private function csrfToken(): string
    {
        $this->browser->request(method: 'GET', uri: '/profile/delete-account/csrf-token');
        self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        $response = json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertIsString($response['csrfToken']);

        return $response['csrfToken'];
    }
}
