<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Functional;

use Capco\UserBundle\Entity\User;
use Symfony\Component\BrowserKit\Cookie;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises account contracts through HTTP with fresh database reads, transactional cleanup and external boundary doubles.
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class PasswordTest extends AccountWebTestCase
{
    private const CHANGE = 'mutation($input: UpdateProfilePasswordInput!) { updateProfilePassword(input: $input) { user { id } error } }';
    private const RESET = 'mutation($input: ResetPasswordInput!) { resetPassword(input: $input) { user { id } error } }';
    private const NEW_PASSWORD = 'Changed456!';

    public function testPasswordChangeUsesRealValidationAndHashing(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->login(email: $email);
        $payload = $this->change(current: self::PASSWORD, new: self::NEW_PASSWORD);
        self::assertNull($payload['error']);
        self::assertTrue(password_verify(password: self::NEW_PASSWORD, hash: (string) $this->reload(id: $id)->getPassword()));
        self::assertSame([['type' => 'user.password', 'body' => ['userId' => $id]]], $this->messages);
        $this->logout();
        $this->login(email: $email, password: self::PASSWORD, accepted: false);
        $this->login(email: $email, password: self::NEW_PASSWORD);
    }

    /** @dataProvider invalidPasswordChanges */
    public function testRejectedPasswordChangeKeepsPersistedHash(string $current, string $new): void
    {
        $user = $this->account();
        $id = $user->getId();
        $hash = $user->getPassword();
        $this->login(email: $user->getEmail());
        // The current API exposes the same message for both validation failures.
        $payload = $this->change(current: $current, new: $new);
        self::assertSame('user.password.not_current', $payload['error']);
        self::assertSame(base64_encode(string: 'User:' . $id), $payload['user']['id']);
        self::assertSame($hash, $this->reload(id: $id)->getPassword());
        self::assertSame([], $this->messages);
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidPasswordChanges(): iterable
    {
        yield 'wrong current password' => ['wrong', self::NEW_PASSWORD];

        yield 'invalid new password' => [self::PASSWORD, 'weak'];
    }

    public function testResetRequestsHideUnknownEmailAndThrottleRepeatedEmail(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->mailer->expects(self::once())->method('createAndSendMessage');
        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $email]);
        $knownLocation = $this->browser->getResponse()->headers->get(key: 'Location');
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $user = $this->reload(id: $id);
        self::assertNotNull($user->getResetPasswordToken());
        self::assertNotNull($user->getPasswordRequestedAt());
        $token = $user->getResetPasswordToken();
        $requestedAt = $user->getPasswordRequestedAt();
        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $email]);
        self::assertSame($knownLocation, $this->browser->getResponse()->headers->get(key: 'Location'));
        $user = $this->reload(id: $id);
        self::assertSame($token, $user->getResetPasswordToken());
        self::assertEquals($requestedAt, $user->getPasswordRequestedAt());
        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $this->uniqueEmail()]);
        self::assertSame($knownLocation, $this->browser->getResponse()->headers->get(key: 'Location'));
    }

    /** @dataProvider resetEmailCasing */
    public function testResetRequestFindsAnEmailWithDifferentCasing(bool $uppercaseStoredEmail): void
    {
        $email = $this->uniqueEmail();
        $storedEmail = $uppercaseStoredEmail ? strtoupper(string: $email) : $email;
        $submittedEmail = $uppercaseStoredEmail ? $email : strtoupper(string: $email);
        $user = $this->account(email: $storedEmail);
        $id = $user->getId();
        self::assertSame($email, $user->getEmailCanonical());
        $this->mailer->expects(self::once())->method('createAndSendMessage');

        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $submittedEmail]);

        self::assertTrue($this->browser->getResponse()->isRedirection());
        $persisted = $this->reload(id: $id);
        self::assertSame($storedEmail, $persisted->getEmail());
        self::assertNotNull($persisted->getResetPasswordToken());
        self::assertNotNull($persisted->getPasswordRequestedAt());
    }

    /** @return iterable<string, array{bool}> */
    public static function resetEmailCasing(): iterable
    {
        yield 'lowercase request, uppercase stored email' => [true];

        yield 'uppercase request, lowercase stored email' => [false];
    }

    public function testCharacterizationGapExpiredResetRequestReusesToken(): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $token = $user->getResetPasswordToken();
        $user->setPasswordRequestedAt(passwordRequestedAt: new \DateTime(datetime: '2000-01-01 00:00:00 UTC'));
        $this->em->flush();
        $this->mailer->expects(self::once())->method('createAndSendMessage');
        $beforeRequest = new \DateTimeImmutable();
        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $user->getEmail()]);
        $afterRequest = new \DateTimeImmutable();
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $user = $this->reload(id: $id);
        self::assertSame($token, $user->getResetPasswordToken());
        self::assertNotNull($user->getPasswordRequestedAt());
        self::assertGreaterThanOrEqual($beforeRequest->getTimestamp(), $user->getPasswordRequestedAt()->getTimestamp());
        self::assertLessThanOrEqual($afterRequest->getTimestamp(), $user->getPasswordRequestedAt()->getTimestamp());
    }

    public function testGraphqlResetConfirmsAnUnconfirmedAccount(): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $email = $user->getEmail();
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $user->setEnabled(enabled: false);
        $this->em->flush();
        self::assertNull($this->reset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD)['error']);
        $user = $this->reload(id: $id);
        self::assertTrue($user->isEnabled());
        self::assertTrue($user->isEmailConfirmed());
        self::assertNotNull($user->getConfirmedAccountAt());
        $this->logout();
        $this->login(email: $email, password: self::NEW_PASSWORD);
    }

    /** @dataProvider rejectedResets */
    public function testRejectedResetDoesNotChangeAccount(bool $unknownToken, string $password, string $error): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $user = $this->reload(id: $id);
        $hash = $user->getPassword();
        $token = $user->getResetPasswordToken();
        $requestedAt = $user->getPasswordRequestedAt();
        $this->mailer->expects(self::never())->method('createAndSendMessage');
        self::assertSame($error, $this->reset(token: $unknownToken ? 'unknown-token' : $token, password: $password)['error']);
        $this->assertViewer(authenticated: false);
        self::assertSame([], $this->messages);
        $user = $this->reload(id: $id);
        self::assertSame($hash, $user->getPassword());
        self::assertSame($token, $user->getResetPasswordToken());
        self::assertEquals($requestedAt, $user->getPasswordRequestedAt());
    }

    /** @return iterable<string, array{bool, string, string}> */
    public static function rejectedResets(): iterable
    {
        yield 'unknown token' => [true, self::NEW_PASSWORD, 'The user with "confirmation token" does not exist for value "unknown-token"'];

        yield 'invalid password' => [false, 'weak', 'Form not valid.'];
    }

    public function testHttpResetRejectsUnknownTokenWithoutAuthenticating(): void
    {
        $this->request(method: 'GET', uri: '/resetting/reset/unknown-token');
        self::assertSame(404, $this->browser->getResponse()->getStatusCode());
        $this->assertViewer(authenticated: false);
    }

    public function testCharacterizationGapGraphqlAcceptsExpiredAndReplayedResetToken(): void
    {
        $user = $this->resetAccount();
        $user->setPasswordRequestedAt(passwordRequestedAt: new \DateTime(datetime: '2000-01-01 00:00:00 UTC'));
        $this->em->flush();
        $id = $user->getId();
        $email = $user->getEmail();
        $token = $user->getResetPasswordToken();
        $this->request(method: 'GET', uri: '/resetting/reset/' . $token);
        self::assertTrue($this->browser->getResponse()->isRedirection());
        self::assertSame('/resetting/request', parse_url(url: (string) $this->browser->getResponse()->headers->get(key: 'Location'), component: \PHP_URL_PATH));
        self::assertNull($this->reset(token: $token, password: self::NEW_PASSWORD)['error']);
        self::assertSame($token, $this->reload(id: $id)->getResetPasswordToken());
        self::assertNull($this->reset(token: $token, password: 'Replayed789!')['error']);
        $this->logout();
        $this->login(email: $email, password: 'Replayed789!');
    }

    public function testCharacterizationGapHttpResetHashesPasswordButKeepsTokenReplayable(): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $email = $user->getEmail();
        $token = $user->getResetPasswordToken();
        $this->submitHttpReset(token: $token, password: self::NEW_PASSWORD);
        self::assertTrue($this->browser->getResponse()->isRedirection());
        self::assertTrue(password_verify(password: self::NEW_PASSWORD, hash: (string) $this->reload(id: $id)->getPassword()));
        self::assertSame($token, $this->reload(id: $id)->getResetPasswordToken());
        $this->submitHttpReset(token: $token, password: 'Replayed789!');
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $this->logout();
        $this->login(email: $email, password: 'Replayed789!');
    }

    /** @dataProvider passwordUpdates */
    public function testOtherSessionsAreInvalidatedAfterPasswordUpdate(string $operation): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->login(email: $email);
        $firstSessionId = $this->browser->getRequest()->getSession()->getId();
        $firstCookies = $this->browser->getCookieJar()->all();
        $this->selectSession(cookies: []);
        $this->login(email: $email);
        self::assertNotSame($firstSessionId, $this->browser->getRequest()->getSession()->getId());
        if ('change' === $operation) {
            self::assertNull($this->change(current: self::PASSWORD, new: self::NEW_PASSWORD)['error']);
        } elseif ('graphql-reset' === $operation) {
            self::assertNull($this->reset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD)['error']);
        } else {
            $this->submitHttpReset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD);
            self::assertTrue($this->browser->getResponse()->isRedirection());
        }
        $this->assertViewer(authenticated: true, accountId: $id);
        $currentCookies = $this->browser->getCookieJar()->all();
        $this->selectSession(cookies: $firstCookies);
        $this->assertViewer(authenticated: false);
        $this->selectSession(cookies: $currentCookies);
        $this->assertViewer(authenticated: true, accountId: $id);
    }

    /** @return iterable<string, array{string}> */
    public static function passwordUpdates(): iterable
    {
        yield 'password change' => ['change'];

        yield 'GraphQL password reset' => ['graphql-reset'];

        yield 'HTTP password reset' => ['http-reset'];
    }

    public function testSecondSessionIsInvalidatedAfterAccountAnonymization(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->login(email: $email);
        $firstSessionId = $this->browser->getRequest()->getSession()->getId();
        $firstCookies = $this->browser->getCookieJar()->all();
        $this->selectSession(cookies: []);
        $this->login(email: $email);
        self::assertNotSame($firstSessionId, $this->browser->getRequest()->getSession()->getId());
        $payload = $this->graphql(query: 'mutation { deleteAccount(input: {type: SOFT}) { errorCode userId } }')['deleteAccount'];
        self::assertNull($payload['errorCode']);
        self::assertSame(base64_encode(string: 'User:' . $id), $payload['userId']);
        self::assertNull($this->reload(id: $id)->getEmail());
        $this->selectSession(cookies: $firstCookies);
        $this->assertViewer(authenticated: false);
        $this->login(email: $email, password: self::PASSWORD, accepted: false);
    }

    /** @param array<Cookie> $cookies */
    private function selectSession(array $cookies): void
    {
        // With a shared kernel, reset the session ID so the listener reads this browser's cookies.
        $session = $this->browser->getRequest()->getSession();
        if ($session->isStarted()) {
            $session->save();
        }
        $session->setId(id: '');
        $this->browser->getCookieJar()->clear();
        foreach ($cookies as $cookie) {
            $this->browser->getCookieJar()->set(cookie: $cookie);
        }
    }

    /** @return array<string, mixed> */
    private function change(string $current, string $new): array
    {
        return $this->graphql(query: self::CHANGE, variables: ['input' => ['current_password' => $current, 'new_password' => $new]])['updateProfilePassword'];
    }

    /** @return array<string, mixed> */
    private function reset(string $token, string $password): array
    {
        return $this->graphql(query: self::RESET, variables: ['input' => ['token' => $token, 'password' => $password]])['resetPassword'];
    }

    private function resetAccount(): User
    {
        $user = $this->account();
        $user->setResetPasswordToken(token: bin2hex(string: random_bytes(length: 16)));
        $user->setPasswordRequestedAt(passwordRequestedAt: new \DateTime());
        $this->em->flush();

        return $user;
    }

    private function submitHttpReset(string $token, string $password): void
    {
        $this->request(method: 'GET', uri: '/resetting/reset/' . $token);
        self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        // The page renders React rather than a form, so obtain the real form's CSRF token.
        $stack = self::getContainer()->get(id: 'request_stack');
        $stack->push($this->browser->getRequest());

        try {
            $csrfToken = self::getContainer()->get(id: 'security.csrf.token_manager')->getToken('recreate_password_form')->getValue();
            $this->browser->getRequest()->getSession()->save();
        } finally {
            $stack->pop();
        }
        $this->request(method: 'POST', uri: '/resetting/reset/' . $token, parameters: [
            'recreate_password_form' => ['_token' => $csrfToken, 'plainPassword' => ['first' => $password, 'second' => $password]],
        ]);
    }
}
