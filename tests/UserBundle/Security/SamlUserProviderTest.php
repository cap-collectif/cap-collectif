<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Security;

use Capco\AppBundle\Entity\UserInvite;
use Capco\Tests\SamlTestKernel;
use Capco\Tests\SamlWebTestCase;
use Capco\UserBundle\Entity\User;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises SAML login through HTTP and reloads SQL effects; only the external SAML client is replaced.
 */
final class SamlUserProviderTest extends SamlWebTestCase
{
    /** @dataProvider invitationCases */
    public function testSamlRequiresMatchingInvitationToken(bool $visitInvitation, bool $matchingEmail, bool $admin): void
    {
        $invitedEmail = $this->uniqueEmail();
        $token = bin2hex(string: random_bytes(length: 16));
        $invitation = (new UserInvite())
            ->setEmail(email: $invitedEmail)
            ->setToken(token: $token)
            ->setIsAdmin(isAdmin: true)
            ->setIsProjectAdmin(isProjectAdmin: false)
            ->setExpiresAt(expiresAt: new \DateTime(datetime: '2100-01-01'))
        ;
        $this->em->persist($invitation);
        $this->em->flush();
        $identifier = $matchingEmail ? $invitedEmail : $this->uniqueEmail();
        $this->samlIdentifier = $identifier;
        $this->configureSaml(attributes: ['email' => [$identifier]]);
        if ($visitInvitation) {
            $this->browser->request(method: 'GET', uri: '/invitation?token=' . $token);
            self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        }

        $this->browser->request(method: 'GET', uri: '/login-saml?_destination=/projects');
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->em->clear();
        $account = $this->em->getRepository(User::class)->findOneBy(criteria: ['samlId' => $identifier]);
        self::assertNotNull($account);
        self::assertSame($admin, \in_array(needle: 'ROLE_ADMIN', haystack: $account->getRoles(), strict: true));
    }

    /** @return iterable<string, array{bool, bool, bool}> */
    public static function invitationCases(): iterable
    {
        yield 'valid token' => [true, true, true];

        yield 'missing token' => [false, true, false];

        yield 'wrong email' => [true, false, false];
    }

    public static function featureFlagOverrides(): array
    {
        // Error page content is rendered by Twig; React rendering belongs to browser tests.
        return array_replace(parent::featureFlagOverrides(), ['server_side_rendering' => false]);
    }

    /** @dataProvider accountStates */
    public function testLoginCreatesOrReusesAnAccountAndPreservesItsLocalProfile(string $state): void
    {
        $identifier = $this->uniqueEmail();
        $this->samlIdentifier = $identifier;
        $expectedUsername = $identifier;
        $expectedEmail = $identifier;
        $existingId = null;
        $existingPassword = null;
        if ('new' !== $state) {
            $email = 'email-with-different-casing' === $state ? strtoupper(string: $identifier) : $identifier;
            $account = $this->account(email: $email)->setUsername(username: 'Local SAML profile');
            if ('linked' === $state) {
                $account->setSamlId(samlId: $identifier);
                $account->setEmail(email: $this->uniqueEmail());
            }
            $expectedEmail = $account->getEmail();
            $expectedUsername = $account->getUsername();
            $existingId = $account->getId();
            $existingPassword = $account->getPassword();
            $account->setLastLogin(lastLogin: new \DateTime(datetime: '2020-01-01 00:00:00'));
            $this->em->flush();
        }
        $neighbor = $this->account();
        $neighborId = $neighbor->getId();
        $neighborEmail = $neighbor->getEmail();
        $this->configureSaml(attributes: ['email' => [$identifier]]);

        $beforeLogin = time();
        $this->browser->request(method: 'GET', uri: '/login-saml?_destination=/projects');

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('/projects', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->em->clear();
        $account = $this->em->getRepository(User::class)->findOneBy(criteria: ['samlId' => $identifier]);
        self::assertInstanceOf(User::class, $account);
        $lastLogin = $account->getLastLogin();
        self::assertNotNull($lastLogin);
        self::assertGreaterThanOrEqual($beforeLogin, $lastLogin->getTimestamp());
        $id = $account->getId();
        self::assertSame($expectedUsername, $account->getUsername());
        self::assertSame($expectedEmail, $account->getEmail());
        self::assertTrue($account->isEnabled());
        self::assertNotEmpty($account->getPassword());
        self::assertCount(1, $account->getUserGroups());
        self::assertSame('SAML', $account->getUserGroups()->first()->getGroup()->getTitle());
        if (null !== $existingId) {
            self::assertSame($existingId, $id);
            self::assertSame($existingPassword, $account->getPassword());
        }
        $this->assertViewer(authenticated: true, userId: $id);

        $this->browser->request(method: 'GET', uri: '/login-saml');
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->assertViewer(authenticated: true, userId: $id);
        $this->em->clear();
        self::assertCount(1, $this->em->getRepository(User::class)->findBy(criteria: ['samlId' => $identifier]));
        $account = $this->reload(id: $id);
        self::assertSame($expectedUsername, $account->getUsername());
        self::assertSame($expectedEmail, $account->getEmail());
        self::assertCount(1, $account->getUserGroups());
        if (null !== $existingPassword) {
            self::assertSame($existingPassword, $account->getPassword());
        }
        $neighbor = $this->reload(id: $neighborId);
        self::assertNull($neighbor->getSamlId());
        self::assertSame($neighborEmail, $neighbor->getEmail());
        self::assertCount(0, $neighbor->getUserGroups());
    }

    /** @return iterable<string, array{string}> */
    public static function accountStates(): iterable
    {
        yield 'new SAML account' => ['new'];

        yield 'local account with the same email' => ['email'];

        yield 'local account with different email casing' => ['email-with-different-casing'];

        yield 'linked account with an updated email' => ['linked'];
    }

    public function testDisabledAccountsCannotLogInThroughSaml(): void
    {
        $account = $this->account();
        $id = $account->getId();
        $identifier = $account->getEmail();
        $account->setSamlId(samlId: $identifier);
        $account->setEnabled(enabled: false);
        $this->em->flush();
        $this->configureSaml(attributes: ['email' => [$identifier]]);

        $this->browser->request(method: 'GET', uri: '/login-saml');

        self::assertSame(401, $this->browser->getResponse()->getStatusCode());
        self::assertSame(['message' => 'Invalid credentials.'], json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR));
        $this->assertViewer(authenticated: false);
        self::assertFalse($this->reload(id: $id)->isEnabled());
    }

    public function testEmptyProviderResponseRejectsLoginWithoutLinkingAnAccount(): void
    {
        $account = $this->account();
        $id = $account->getId();
        $password = $account->getPassword();
        $this->configureSaml(attributes: []);

        $this->browser->request(method: 'GET', uri: '/login-saml');

        self::assertSame(401, $this->browser->getResponse()->getStatusCode());
        self::assertSame(['message' => 'No credentials provided.'], json_decode(json: (string) $this->browser->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR));
        $this->assertViewer(authenticated: false);
        $account = $this->reload(id: $id);
        self::assertNull($account->getSamlId());
        self::assertSame($password, $account->getPassword());
        self::assertCount(0, $account->getUserGroups());
    }

    public function testSamlIdentifierTakesPrecedenceOverAnotherAccountsEmail(): void
    {
        $identifier = $this->uniqueEmail();
        $this->samlIdentifier = $identifier;
        $linkedAccount = $this->account()->setSamlId(samlId: $identifier);
        $linkedId = $linkedAccount->getId();
        $linkedEmail = $linkedAccount->getEmail();
        $emailAccount = $this->account(email: $identifier);
        $emailId = $emailAccount->getId();
        $emailPassword = $emailAccount->getPassword();
        $this->em->flush();
        $this->configureSaml(attributes: ['email' => [$identifier]]);

        $this->browser->request(method: 'GET', uri: '/login-saml');

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->assertViewer(authenticated: true, userId: $linkedId);
        $linkedAccount = $this->reload(id: $linkedId);
        self::assertSame($linkedEmail, $linkedAccount->getEmail());
        self::assertSame($identifier, $linkedAccount->getSamlId());
        self::assertCount(1, $linkedAccount->getUserGroups());
        self::assertSame('SAML', $linkedAccount->getUserGroups()->first()->getGroup()->getTitle());
        $emailAccount = $this->reload(id: $emailId);
        self::assertNull($emailAccount->getSamlId());
        self::assertSame($identifier, $emailAccount->getEmail());
        self::assertSame($emailPassword, $emailAccount->getPassword());
        self::assertCount(0, $emailAccount->getUserGroups());
    }

    /** @dataProvider identityProviders */
    public function testLoginUsesTheConfiguredIdentityAttribute(string $idp, string $attribute): void
    {
        $account = $this->account();
        $id = $account->getId();
        $email = $account->getEmail();
        $password = $account->getPassword();
        $this->configureSaml(attributes: [$attribute => [$email], 'unrelated-attribute' => ['other@example.test']], idp: $idp);

        $this->browser->request(method: 'GET', uri: '/login-saml');

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('/', $this->browser->getResponse()->headers->get(key: 'Location'));
        $this->assertViewer(authenticated: true, userId: $id);
        $account = $this->reload(id: $id);
        self::assertSame($email, $account->getSamlId());
        self::assertSame($email, $account->getEmail());
        self::assertSame($password, $account->getPassword());
        self::assertCount(1, $account->getUserGroups());
        self::assertSame('SAML', $account->getUserGroups()->first()->getGroup()->getTitle());
    }

    /** @dataProvider identityProviders */
    public function testCharacterizationGapMissingIdentityAttributeShowsPublicErrorPage(string $idp, string $attribute): void
    {
        $account = $this->account();
        $id = $account->getId();
        $password = $account->getPassword();
        $this->configureSaml(attributes: ['unrelated-attribute' => [$account->getEmail()]], idp: $idp);

        $crawler = $this->browser->request(method: 'GET', uri: '/login-saml');

        self::assertSame(500, $this->browser->getResponse()->getStatusCode());
        $translator = self::getContainer()->get(id: 'translator');
        $locale = $this->browser->getRequest()->getLocale();
        self::assertSelectorTextSame(selector: 'h1', text: $translator->trans('error-500-title', ['code' => 500], 'CapcoAppBundle', $locale));
        self::assertSelectorTextContains(selector: 'main a[href="/"]', text: $translator->trans('error.to_homepage', [], 'CapcoAppBundle', $locale));
        self::assertSelectorTextContains(selector: 'main a[href="/contact"]', text: $translator->trans('error.report', [], 'CapcoAppBundle', $locale));
        self::assertStringNotContainsString(sprintf("Attribute '%s' was not found", $attribute), $crawler->text());
        self::assertStringNotContainsString('MissingSamlAuthAttributeException', (string) $this->browser->getResponse()->getContent());

        $this->assertViewer(authenticated: false);
        $account = $this->reload(id: $id);
        self::assertNull($account->getSamlId());
        self::assertSame($password, $account->getPassword());
        self::assertCount(0, $account->getUserGroups());
    }

    /** @return iterable<string, array{string, string}> */
    public static function identityProviders(): iterable
    {
        yield 'development' => ['dev', 'email'];

        yield 'Grand Est' => ['grandest', 'email'];

        yield 'Lyon 1' => ['univ-lyon1', 'urn:oid:0.9.2342.19200300.100.1.3'];

        yield 'CD59' => ['cd59', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'];

        yield 'April' => ['april', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'];

        yield 'Clermont' => ['clermont', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'];

        yield 'Sorbonne' => ['sorbonne', 'mail'];
    }

    /** @param array<string, mixed> $options */
    protected static function createKernel(array $options = []): SamlTestKernel
    {
        // Exercise the public error page even when the local environment enables debug.
        $options['debug'] = false;

        return parent::createKernel(options: $options);
    }
}
