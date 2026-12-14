<?php

declare(strict_types=1);

namespace Capco\Tests\Controller\Api;

use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;

/**
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the shield through HTTP with persisted roles, explicit responses and isolated accounts.
 *
 * @internal
 */
final class PlatformAccessTest extends IdentityWebTestCase
{
    public static function featureFlagOverrides(): array
    {
        return [...parent::featureFlagOverrides(), 'shield_mode' => true, 'shield_authorization_controls' => true, 'shield_authorized_users_only' => true];
    }

    public function testAnonymousVisitorStillSeesTheExistingShield(): void
    {
        $this->browser->request(method: 'GET', uri: '/');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('id="shield-mode"', (string) $this->browser->getResponse()->getContent());
        self::assertStringContainsString('ShieldApp', (string) $this->browser->getResponse()->getContent());
        $this->graphql(query: '{ projects { totalCount } }');
    }

    public function testDeniedUserKeepsGraphqlAndLogoutAccess(): void
    {
        $this->browser->loginUser(user: $this->account());
        $this->browser->request(method: 'GET', uri: '/');
        self::assertResponseStatusCodeSame(expectedCode: 403);
        self::assertStringContainsString('id="shield-mode"', (string) $this->browser->getResponse()->getContent());
        $shieldProps = $this->browser->getCrawler()->filter(selector: 'script[data-component-name="ShieldApp"]');
        self::assertCount(1, $shieldProps);
        $props = json_decode(json: $shieldProps->text(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertTrue($props['accessDenied']);
        $this->graphql(query: '{ viewer { id } projects { totalCount } }');
        $this->browser->request(method: 'GET', uri: '/logout');
        self::assertTrue($this->browser->getResponse()->isRedirection());
    }

    public function testDeniedUserCannotReadTheSitemapThroughGraphql(): void
    {
        $this->browser->loginUser(user: $this->account());

        $response = $this->graphResponse(query: '{ sitemap { homeUrl projects { title } } }');

        self::assertNotEmpty($response['errors'] ?? []);
        self::assertSame(['sitemap'], $response['errors'][0]['path']);
        self::assertNull($response['data'] ?? null);
    }

    public function testAuthorizedUserCanReadTheSitemapThroughGraphql(): void
    {
        $user = $this->account();
        $user->addRole(role: 'ROLE_SHIELD_AUTHORIZED_USER');
        $this->em->flush();
        $this->browser->loginUser(user: $user);

        $sitemap = $this->graphql(query: '{ sitemap { homeUrl } }')['sitemap'];

        self::assertNotEmpty($sitemap['homeUrl']);
    }

    /** @dataProvider allowedRoles */
    public function testAuthorizedUsersPassTheShield(string $role): void
    {
        $user = $this->account();
        $user->addRole(role: $role);
        $this->em->flush();
        $this->browser->loginUser(user: $user);
        $this->browser->request(method: 'GET', uri: '/');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('id="shield-mode"', (string) $this->browser->getResponse()->getContent());
    }

    /** @return iterable<string, array{string}> */
    public static function allowedRoles(): iterable
    {
        yield 'authorized user' => ['ROLE_SHIELD_AUTHORIZED_USER'];

        yield 'admin inherits access' => ['ROLE_ADMIN'];

        yield 'super-admin inherits access' => ['ROLE_SUPER_ADMIN'];
    }

    public function testRevocationAppliesToAnExistingSession(): void
    {
        $user = $this->account();
        $user->addRole(role: 'ROLE_SHIELD_AUTHORIZED_USER');
        $this->em->flush();
        $this->browser->loginUser(user: $user);
        $this->browser->request(method: 'GET', uri: '/');
        self::assertResponseIsSuccessful();
        $sessionUser = self::getContainer()->get(id: 'security.token_storage')->getToken()?->getUser();
        self::assertInstanceOf(User::class, $sessionUser);

        // Revoke access on a separate instance, leaving the authenticated user's snapshot intact.
        $updatedUser = $this->reload(id: $user->getId());
        self::assertNotSame($sessionUser, $updatedUser);
        $updatedUser->removeRole(role: 'ROLE_SHIELD_AUTHORIZED_USER');
        $this->em->flush();
        $this->em->clear();
        self::assertContains('ROLE_SHIELD_AUTHORIZED_USER', $sessionUser->getRoles());
        $this->browser->request(method: 'GET', uri: '/');
        self::assertResponseStatusCodeSame(expectedCode: 403);
        $this->assertViewer(authenticated: true, userId: $user->getId());
    }

    /** @dataProvider shieldControls */
    public function testDisablingShieldControlPreservesTheRestrictionSetting(string $control): void
    {
        $this->browser->loginUser(user: $this->account());
        $this->setFeatureFlags(overrides: [$control => false]);
        $this->browser->request(method: 'GET', uri: '/');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('id="shield-mode"', (string) $this->browser->getResponse()->getContent());
        $flags = $this->graphql(query: '{ featureFlags { type enabled } }')['featureFlags'];
        self::assertTrue(array_column(array: $flags, column_key: 'enabled', index_key: 'type')['shield_authorized_users_only']);
        $this->setFeatureFlags(overrides: [$control => true]);
        $this->browser->request(method: 'GET', uri: '/');
        self::assertResponseStatusCodeSame(expectedCode: 403);
    }

    /** @return iterable<string, array{string}> */
    public static function shieldControls(): iterable
    {
        yield 'shield' => ['shield_mode'];

        yield 'authorized-user shield feature' => ['shield_authorization_controls'];
    }

    public function testShieldWithoutRoleRestrictionAllowsOrdinaryUsers(): void
    {
        $this->setFeatureFlags(overrides: ['shield_authorized_users_only' => false]);
        $this->browser->loginUser(user: $this->account());
        $this->browser->request(method: 'GET', uri: '/');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('id="shield-mode"', (string) $this->browser->getResponse()->getContent());
    }

    public function testMediaStillReachesItsExistingHandler(): void
    {
        $this->browser->loginUser(user: $this->account());
        $this->browser->request(method: 'GET', uri: '/media/default/0001/01/not-a-file.jpg');
        self::assertResponseStatusCodeSame(expectedCode: 404);
    }

    /** @dataProvider passwordResetRoles */
    public function testPasswordResetRemainsAvailableBehindTheShield(bool $authorized, bool $authenticated): void
    {
        $user = $this->account();
        if ($authorized) {
            $user->addRole(role: 'ROLE_SHIELD_AUTHORIZED_USER');
        }
        $id = $user->getId();
        $roles = $user->getRoles();
        $this->em->flush();
        if ($authenticated) {
            $this->browser->loginUser(user: $user);
        }

        $this->browser->request(method: 'GET', uri: '/resetting/request');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists(selector: 'script[data-component-name="NavbarApp"]');
        $this->browser->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $user->getEmail()]);
        self::assertResponseRedirects(expectedLocation: '/resetting/check-email');
        $this->browser->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists(selector: 'script[data-component-name="NavbarApp"]');
        $token = $this->reload(id: $id)->getResetPasswordToken();
        self::assertNotNull($token);
        $this->browser->request(method: 'GET', uri: '/resetting/reset/' . $token);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists(selector: 'script[data-component-name="ResetPasswordApp"]');
        self::assertSelectorNotExists(selector: 'script[data-component-name="NavbarApp"]');

        $payload = $this->graphql(
            query: 'mutation($input: ResetPasswordInput!) { resetPassword(input: $input) { user { id } error } }',
            variables: ['input' => ['token' => $token, 'password' => 'Changed456!']]
        )['resetPassword'];
        self::assertNull($payload['error']);
        $updated = $this->reload(id: $id);
        self::assertTrue(password_verify(password: 'Changed456!', hash: (string) $updated->getPassword()));
        self::assertSame($roles, $updated->getRoles());
        $this->browser->request(method: 'GET', uri: '/');
        self::assertResponseStatusCodeSame(expectedCode: $authorized ? 200 : 403);
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function passwordResetRoles(): iterable
    {
        yield 'ordinary user, signed out' => [false, false];

        yield 'authorized user, signed out' => [true, false];

        yield 'ordinary user, signed in' => [false, true];

        yield 'authorized user, signed in' => [true, true];
    }

    public function testPasswordRecoveryKeepsNavigationWhenTheShieldIsDisabled(): void
    {
        $this->setFeatureFlags(overrides: ['shield_mode' => false]);
        $this->browser->request(method: 'GET', uri: '/resetting/request');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists(selector: 'script[data-component-name="NavbarApp"]');
    }
}
