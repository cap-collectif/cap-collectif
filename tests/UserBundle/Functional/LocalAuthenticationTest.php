<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Functional;

use Capco\AppBundle\Anonymizer\UserAnonymizer;
use Capco\UserBundle\Entity\User;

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
final class LocalAuthenticationTest extends AccountWebTestCase
{
    public function testLoginLogoutAndInvalidCredentials(): void
    {
        $user = $this->account();
        $email = $user->getEmail();
        $this->login(email: $email, password: 'wrong-password', accepted: false);
        $this->login(email: $this->uniqueEmail(), password: self::PASSWORD, accepted: false);
        $this->login(email: $email);
        $this->logout();
    }

    public function testLogoutWithUnknownDeleteTypeEndsSessionAndIgnoresExternalReferer(): void
    {
        $this->login(email: $this->account()->getEmail());

        $this->request(method: 'GET', uri: '/logout?deleteType=unknown', server: ['HTTP_REFERER' => 'https://other.test/legal']);

        self::assertResponseRedirects(expectedLocation: '/', expectedCode: 302);
        $this->assertViewer(authenticated: false);
    }

    /** @dataProvider logoutDestinations */
    public function testAnonymousLogoutRedirect(string $uri, ?string $referer, string $expected): void
    {
        $server = null === $referer ? [] : ['HTTP_REFERER' => $referer];
        $this->request(method: 'GET', uri: $uri, server: $server);

        self::assertResponseRedirects(expectedLocation: $expected, expectedCode: 302);
    }

    /** @return iterable<string, array{string, ?string, string}> */
    public static function logoutDestinations(): iterable
    {
        yield 'missing header' => ['/logout', null, '/'];

        yield 'same origin' => ['/logout', 'https://capco.test/actualités?q=%C3%A9', 'https://capco.test/actualités?q=%C3%A9'];

        yield 'external host' => ['/logout', 'https://other.test/legal', '/'];

        yield 'account deletion' => ['/logout?deleteType=SOFT', 'https://other.test/', '/?deleteType=SOFT'];
    }

    public function testSuccessfulLoginUpdatesLastLogin(): void
    {
        $user = $this->account();
        $userId = $user->getId();
        $previousLogin = new \DateTime(datetime: '2020-01-01 00:00:00');
        $user->setLastLogin(lastLogin: $previousLogin);
        $this->em->flush();

        $this->request(method: 'POST', uri: '/login_check', parameters: [], files: [], server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(value: [
            'username' => $user->getEmail(), 'password' => 'wrong-password',
        ], flags: \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(expectedCode: 401);
        self::assertEquals($previousLogin, $this->reload(id: $userId)->getLastLogin());

        $beforeLogin = time();
        $this->request(method: 'POST', uri: '/login_check', parameters: [], files: [], server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(value: [
            'username' => $user->getEmail(), 'password' => self::PASSWORD,
        ], flags: \JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        self::assertTrue(json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR)['success']);
        $lastLogin = $this->reload(id: $userId)->getLastLogin();
        self::assertNotNull($lastLogin);
        self::assertGreaterThanOrEqual($beforeLogin, $lastLogin->getTimestamp());
    }

    /** @dataProvider accountStates */
    public function testCharacterizesLoginForAccountStates(string $state, bool $accepted, int $status, bool $sessionAccess): void
    {
        $user = $this->account();
        $email = $user->getEmail();
        if ('unconfirmed' === $state) {
            $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        } elseif ('deleted' === $state) {
            $user->setDeletedAccountAt(date: new \DateTime(datetime: '2026-01-01 00:00:00 UTC'));
        } elseif ('anonymized' === $state) {
            self::getContainer()->get(id: UserAnonymizer::class)->anonymize($user);
        }
        $this->em->flush();
        $this->login(email: $email, password: self::PASSWORD, accepted: $accepted, status: $status, sessionAccess: $sessionAccess);
    }

    /** @return iterable<string, array{string, bool, int, bool}> */
    public static function accountStates(): iterable
    {
        yield 'confirmed' => ['confirmed', true, 200, true];

        yield 'unconfirmed' => ['unconfirmed', false, 200, false];

        yield 'deleted marker' => ['deleted', true, 200, false];

        yield 'anonymized' => ['anonymized', false, 401, false];
    }

    public function testDisabledAccountsCannotLogIn(): void
    {
        $user = $this->account();
        $user->setEnabled(enabled: false);
        $this->em->flush();
        $this->login(email: $user->getEmail(), password: self::PASSWORD, accepted: false);
    }

    public function testCharacterizationGapLockedAccountsCanLogin(): void
    {
        $user = $this->account();
        $user->setLocked(value: true);
        $this->em->flush();
        $this->login(email: $user->getEmail());
    }

    public function testRegistrationPersistsCanonicalFieldsAndAllowsCanonicalEmailLogin(): void
    {
        $suffix = bin2hex(string: random_bytes(length: 8));
        $canonicalEmail = 'mixedcase-' . $suffix . '@gmail.com';
        $user = $this->registerAccount(email: 'MixedCase-' . $suffix . '@gmail.com', username: 'MiXeD Username');
        $user = $this->reload(id: $user->getId());
        self::assertSame($canonicalEmail, $user->getEmailCanonical());
        self::assertSame('mixed username', $user->getUsernameCanonical());
        $this->confirmAndLogin(user: $user, email: $canonicalEmail);
    }

    /**
     * @dataProvider administrativeRoles
     *
     * @param list<string> $roles
     */
    public function testInheritedRolesControlAdministrativeAccess(array $roles, int $status): void
    {
        $user = $this->account();
        $user->setRoles(roles: $roles);
        $this->em->flush();
        $this->login(email: $user->getEmail());
        $this->request(method: 'GET', uri: '/admin/');
        self::assertSame($status, $this->browser->getResponse()->getStatusCode());
        if (301 === $status) {
            self::assertSame('/admin/dashboard', parse_url(url: (string) $this->browser->getResponse()->headers->get(key: 'Location'), component: \PHP_URL_PATH));
        }
    }

    /** @return iterable<string, array{list<string>, int}> */
    public static function administrativeRoles(): iterable
    {
        yield 'default account roles' => [[], 403];

        yield 'ordinary account' => [['ROLE_USER'], 403];

        yield 'mediator' => [['ROLE_MEDIATOR'], 403];

        yield 'project administrator' => [['ROLE_PROJECT_ADMIN'], 403];

        yield 'administrator' => [['ROLE_ADMIN'], 301];

        yield 'duplicate administrator roles' => [['ROLE_ADMIN', 'ROLE_ADMIN', 'ROLE_USER'], 301];

        yield 'super administrator inherits administration' => [['ROLE_SUPER_ADMIN'], 301];
    }

    private function registerAccount(string $email, string $username): User
    {
        $this->allowRegistrationWithoutCustomResponses();
        $payload = $this->graphql(
            query: 'mutation($input: RegisterInput!) { register(input: $input) { user { id } errorsCode } }',
            variables: ['input' => ['email' => $email, 'username' => $username, 'plainPassword' => self::PASSWORD, 'responses' => [], 'captcha' => 'test']]
        )['register'];
        self::assertNull($payload['errorsCode']);
        self::assertNotNull($payload['user']);
        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]);
        self::assertInstanceOf(User::class, $user);
        self::assertSame(base64_encode(string: 'User:' . $user->getId()), $payload['user']['id']);

        return $user;
    }

    private function confirmAndLogin(User $user, string $email): void
    {
        self::assertNotNull($user->getConfirmationToken());
        $this->request(method: 'GET', uri: '/account/email_confirmation/' . $user->getConfirmationToken());
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $this->logout();
        $this->login(email: $email);
    }
}
