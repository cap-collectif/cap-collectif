<?php

declare(strict_types=1);

namespace Capco\Tests\Authentication;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Entity\SSO\FranceConnectSSOConfiguration;
use Capco\AppBundle\Entity\UserInvite;
use Capco\Tests\OAuthWebTestCase;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\Core\User\OauthUserProvider;
use Capco\UserBundle\Security\Core\User\UserEmailProvider;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use HWI\Bundle\OAuthBundle\Security\Core\Authentication\Token\OAuthToken;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises provider claims and account association through HTTP with real persistence and provider transport stubs.
 */
final class OauthUserProviderTest extends OAuthWebTestCase
{
    /** @dataProvider invitationCases */
    public function testSsoRequiresTheMatchingInvitationToken(bool $visitInvitation, bool $matchingEmail, bool $admin): void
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
        $email = $matchingEmail ? $invitedEmail : $this->uniqueEmail();
        $this->configureProvider(provider: 'openid', email: $email);
        if ($visitInvitation) {
            $this->browser->request(method: 'GET', uri: '/invitation?token=' . $token);
            self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        }

        $this->completeLogin(provider: 'openid');

        $account = $this->providerAccount(field: 'openId');
        self::assertSame($admin, \in_array(needle: 'ROLE_ADMIN', haystack: $account->getRoles(), strict: true));
    }

    /** @return iterable<string, array{bool, bool, bool}> */
    public static function invitationCases(): iterable
    {
        yield 'valid invitation' => [true, true, true];

        yield 'no invitation' => [false, true, false];

        yield 'wrong email' => [true, false, false];
    }

    /** @dataProvider organizationInvitationCases */
    public function testSsoRequiresTokenToAcceptOrganizationInvitation(bool $visitInvitation): void
    {
        $email = $this->uniqueEmail();
        $token = bin2hex(string: random_bytes(length: 16));
        $creator = $this->account();
        $organization = (new Organization())
            ->setTitle(title: 'SSO organization')
            ->setBody(body: 'Organization')
            ->setEmail(email: $this->uniqueEmail())
        ;
        $invitation = (new UserInvite())
            ->setEmail(email: $email)
            ->setToken(token: $token)
            ->setIsAdmin(isAdmin: false)
            ->setIsProjectAdmin(isProjectAdmin: false)
            ->setExpiresAt(expiresAt: new \DateTime(datetime: '2100-01-01'))
        ;
        $pending = (new PendingOrganizationInvitation())
            ->setEmail(email: $email)
            ->setOrganization(organization: $organization)
            ->setCreator(creator: $creator)
            ->setRole(role: 'user')
            ->setToken(token: $token)
            ->setExpiresAt(expiresAt: new \DateTime(datetime: '2100-01-01'))
        ;
        $this->em->persist($organization);
        $this->em->persist($invitation);
        $this->em->persist($pending);
        $this->em->flush();
        $organizationId = $organization->getId();
        $pendingId = $pending->getId();
        $this->configureProvider(provider: 'openid', email: $email);
        if ($visitInvitation) {
            $this->browser->request(method: 'GET', uri: '/invitation?token=' . $token);
            self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        }

        $this->completeLogin(provider: 'openid');

        $account = $this->providerAccount(field: 'openId');
        $this->em->clear();
        $membership = $this->em->getRepository(OrganizationMember::class)->findOneBy(criteria: ['user' => $account->getId(), 'organization' => $organizationId]);
        self::assertSame($visitInvitation, null !== $membership);
        self::assertSame(!$visitInvitation, null !== $this->em->find(className: PendingOrganizationInvitation::class, id: $pendingId));
    }

    /** @return iterable<string, array{bool}> */
    public static function organizationInvitationCases(): iterable
    {
        yield 'valid token' => [true];

        yield 'missing token' => [false];
    }

    public function testSsoRejectsInvitationThatExpiresDuringAuthentication(): void
    {
        $email = $this->uniqueEmail();
        $token = bin2hex(string: random_bytes(length: 16));
        $invitation = (new UserInvite())
            ->setEmail(email: $email)
            ->setToken(token: $token)
            ->setIsAdmin(isAdmin: true)
            ->setIsProjectAdmin(isProjectAdmin: false)
            ->setExpiresAt(expiresAt: new \DateTime(datetime: '2100-01-01'))
        ;
        $this->em->persist($invitation);
        $this->em->flush();
        $this->configureProvider(provider: 'openid', email: $email);
        $this->browser->request(method: 'GET', uri: '/invitation?token=' . $token);
        self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        $parameters = $this->beginLogin(provider: 'openid');
        $this->em->clear();
        $invitation = $this->em->getRepository(UserInvite::class)->findOneBy(criteria: ['token' => $token]);
        self::assertNotNull($invitation);
        $invitation->setExpiresAt(expiresAt: new \DateTime(datetime: '2000-01-01'));
        $this->em->flush();
        $this->setProviderNonce(nonce: $parameters['nonce']);
        $this->browser->request(method: 'GET', uri: '/login/check-openid?' . http_build_query(data: ['code' => 'authorization-code', 'state' => $parameters['state'], '_destination' => '/projects']));
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());

        self::assertNotContains('ROLE_ADMIN', $this->providerAccount(field: 'openId')->getRoles());
    }

    /** @dataProvider openidEmailClaims */
    public function testOpenidCallbackSelectsTheEmailClaimWithoutLinkingAnUnrelatedAccount(string $instance, string $claim, bool $usesClaim): void
    {
        $localAccount = $this->account();
        $localId = $localAccount->getId();
        $email = $localAccount->getEmail();
        $password = $localAccount->getPassword();
        $this->configureProvider(provider: 'openid', email: $email);
        $claims = ['sub' => $this->providerSubject, 'given_name' => 'Provider', 'family_name' => 'Person', $claim => $email];
        $this->providerResponses['/openid/userinfo'] = $claims;

        $this->completeLogin(provider: 'openid');

        $account = $this->providerAccount(field: 'openId');
        if ($usesClaim) {
            self::assertSame($localId, $account->getId());
        }
        self::assertSame($usesClaim ? $email : null, $account->getEmail());
        self::assertSame($this->providerSubject, $account->getOpenId());
        self::assertSame('provider-access-token', $account->getOpenIdAccessToken());
        self::assertSame(['SSO', 'SSO openid'], $this->groupTitles(account: $account));
        $this->assertViewer(authenticated: true, userId: $account->getId());
        $localAccount = $this->reload(id: $localId);
        self::assertSame($email, $localAccount->getEmail());
        self::assertSame($password, $localAccount->getPassword());
        if (!$usesClaim) {
            self::assertSame('user:' . $account->getId(), $account->getUserIdentifier());
            $reloadedAccount = self::getContainer()->get(id: UserEmailProvider::class)->loadUserByIdentifier($account->getUserIdentifier());
            self::assertInstanceOf(User::class, $reloadedAccount);
            self::assertSame($account->getId(), $reloadedAccount->getId());
            self::assertNotSame($localId, $account->getId());
            self::assertNull($localAccount->getOpenId());
            self::assertCount(0, $localAccount->getUserGroups());
        }
    }

    /** @return iterable<string, array{instance: string, claim: string, usesClaim: bool}> */
    public static function openidEmailClaims(): iterable
    {
        yield 'standard email' => ['instance' => 'dev', 'claim' => 'email', 'usesClaim' => true];

        yield 'Red Hat mail fallback' => ['instance' => 'dev', 'claim' => 'mail', 'usesClaim' => true];

        yield 'CATP other email fallback' => ['instance' => 'catp', 'claim' => 'other email', 'usesClaim' => true];

        yield 'other email ignored outside CATP' => ['instance' => 'dev', 'claim' => 'other email', 'usesClaim' => false];
    }

    /** @dataProvider occitanieUsernames */
    public function testOccitanieUsesThePreferredUsernameOrGeneratesOneFromInitials(string $instance, ?string $preferredUsername): void
    {
        $this->configureProvider(provider: 'openid', email: $this->uniqueEmail());
        $this->providerResponses['/openid/userinfo']['given_name'] = 'Marie';
        $this->providerResponses['/openid/userinfo']['family_name'] = 'Dupont';
        if (null === $preferredUsername) {
            unset($this->providerResponses['/openid/userinfo']['preferred_username']);
        } else {
            $this->providerResponses['/openid/userinfo']['preferred_username'] = $preferredUsername;
        }

        $this->completeLogin(provider: 'openid');

        $username = $this->providerAccount(field: 'openId')->getUsername();
        if (null !== $preferredUsername) {
            self::assertSame($preferredUsername, $username);

            return;
        }
        self::assertNotNull($username);
        self::assertMatchesRegularExpression('/^MD[0-9a-f]{4}$/D', $username);
    }

    /** @return iterable<string, array{instance: string, preferredUsername: ?string}> */
    public static function occitanieUsernames(): iterable
    {
        yield 'preferred username' => ['instance' => 'occitanie', 'preferredUsername' => 'Lilas'];

        yield 'initials and random suffix' => ['instance' => 'occitanie', 'preferredUsername' => null];
    }

    /** @dataProvider catpInstance */
    public function testCatpCallbackPrefersThePrimaryEmailOverTheAlternativeEmail(string $instance): void
    {
        $primary = $this->account();
        $alternative = $this->account();
        $primaryId = $primary->getId();
        $alternativeId = $alternative->getId();
        $this->configureProvider(provider: 'openid', email: $primary->getEmail());
        $this->providerResponses['/openid/userinfo']['other email'] = $alternative->getEmail();

        $this->completeLogin(provider: 'openid');

        $account = $this->providerAccount(field: 'openId');
        self::assertSame($primaryId, $account->getId());
        $this->assertViewer(authenticated: true, userId: $primaryId);
        $alternative = $this->reload(id: $alternativeId);
        self::assertNull($alternative->getOpenId());
        self::assertCount(0, $alternative->getUserGroups());
    }

    /** @return iterable<string, array{instance: string}> */
    public static function catpInstance(): iterable
    {
        yield 'CATP' => ['instance' => 'catp'];
    }

    /** @dataProvider openidTokenClaims */
    public function testOpenidCallbackPersistsTheTokenSelectedForTheInstance(string $instance, string $expectedToken): void
    {
        $email = $this->uniqueEmail();
        $this->configureProvider(provider: 'openid', email: $email);
        $idToken = $this->unsignedClaims(claims: ['sub' => $this->providerSubject, 'email' => $email, 'given_name' => 'Provider', 'family_name' => 'Person']);
        $this->providerResponses['/openid/token'] = ['id_token' => $idToken, 'access_token' => 'provider-access-token'];

        $this->completeLogin(provider: 'openid');

        $account = $this->providerAccount(field: 'openId');
        self::assertSame($email, $account->getEmail());
        self::assertSame('id_token' === $expectedToken ? $idToken : 'provider-access-token', $account->getOpenIdAccessToken());
        $this->assertViewer(authenticated: true, userId: $account->getId());
    }

    /** @return iterable<string, array{instance: string, expectedToken: string}> */
    public static function openidTokenClaims(): iterable
    {
        yield 'standard access token' => ['instance' => 'dev', 'expectedToken' => 'access_token'];

        yield 'CATP ID token priority' => ['instance' => 'catp', 'expectedToken' => 'id_token'];
    }

    /** @dataProvider openidRefreshPolicies */
    public function testOpenidReconnectionRespectsTheProfileRefreshPolicy(string $instance, bool $refreshes): void
    {
        $account = $this->account()->setOpenId(openId: $this->providerSubject)->setUsername(username: 'Local profile');
        $id = $account->getId();
        $localEmail = $account->getEmail();
        $password = $account->getPassword();
        $this->em->flush();
        $providerEmail = $this->uniqueEmail();
        $this->configureProvider(provider: 'openid', email: $providerEmail);

        $this->completeLogin(provider: 'openid');

        $account = $this->reload(id: $id);
        self::assertSame($refreshes ? $providerEmail : $localEmail, $account->getEmail());
        self::assertSame('Local profile', $account->getUsername());
        self::assertSame($password, $account->getPassword());
        self::assertSame('provider-access-token', $account->getOpenIdAccessToken());
        $this->assertViewer(authenticated: true, userId: $id);
    }

    /** @return iterable<string, array{instance: string, refreshes: bool}> */
    public static function openidRefreshPolicies(): iterable
    {
        yield 'standard profile preserved' => ['instance' => 'dev', 'refreshes' => false];

        yield 'CATP email refreshed' => ['instance' => 'catp', 'refreshes' => true];
    }

    public function testFacebookCallbackCreatesAnAccountWithoutAnEmailClaim(): void
    {
        $this->configureProvider(provider: 'facebook', email: $this->uniqueEmail());
        unset($this->providerResponses['/v8.0/me']['email']);

        $this->completeLogin(provider: 'facebook');

        $account = $this->providerAccount(field: 'facebook_id');
        self::assertNull($account->getEmail());
        self::assertSame('user:' . $account->getId(), $account->getUserIdentifier());
        $reloadedAccount = self::getContainer()->get(id: UserEmailProvider::class)->loadUserByIdentifier($account->getUserIdentifier());
        self::assertInstanceOf(User::class, $reloadedAccount);
        self::assertSame($account->getId(), $reloadedAccount->getId());
        self::assertSame('Provider Person', $account->getUsername());
        self::assertSame('provider-access-token', $account->getFacebookAccessToken());
        self::assertTrue($account->isEnabled());
        self::assertSame(['SSO', 'SSO facebook'], $this->groupTitles(account: $account));
        $this->assertViewer(authenticated: true, userId: $account->getId());
    }

    /** @dataProvider openidAssociations */
    public function testOpenidAssociationMovesTheProviderIdentityAndPreservesBothLocalAccounts(string $instance, string $claim, bool $usesIdToken): void
    {
        $previous = $this->account();
        $previousId = $previous->getId();
        $previousEmail = $previous->getEmail();
        $previousPassword = $previous->getPassword();
        $current = $this->account();
        $currentId = $current->getId();
        $currentEmail = $current->getEmail();
        $currentPassword = $current->getPassword();
        // Without a matching identity, association must find the previous account by its provider email.
        if ('subject' === $claim) {
            $previous->setOpenId(openId: $this->providerSubject)->setOpenIdAccessToken(accessToken: 'previous-token');
        }
        $this->em->flush();
        $this->configureProvider(provider: 'openid', email: $previousEmail);
        $claims = ['sub' => $this->providerSubject, 'given_name' => 'Provider', 'family_name' => 'Person'];
        $claims['subject' === $claim ? 'email' : $claim] = 'sub' === $claim ? $this->providerSubject : $previousEmail;
        if ('sub' === $claim) {
            $previous->setEmail(email: $this->providerSubject);
            $previousEmail = $previous->getEmail();
            $this->em->flush();
        }
        $this->providerResponses['/openid/userinfo'] = $claims;
        $idToken = $this->unsignedClaims(claims: $claims);
        if ($usesIdToken) {
            $this->providerResponses['/openid/token']['id_token'] = $idToken;
        }

        $this->associateProvider(provider: 'openid', current: $current);

        $current = $this->reload(id: $currentId);
        self::assertSame($this->providerSubject, $current->getOpenId());
        self::assertSame($usesIdToken ? $idToken : 'provider-access-token', $current->getOpenIdAccessToken());
        self::assertSame($currentEmail, $current->getEmail());
        self::assertSame($currentPassword, $current->getPassword());
        $previous = $this->reload(id: $previousId);
        self::assertNull($previous->getOpenId());
        self::assertNull($previous->getOpenIdAccessToken());
        self::assertSame($previousEmail, $previous->getEmail());
        self::assertSame($previousPassword, $previous->getPassword());
        $this->assertViewer(authenticated: true, userId: $currentId);
    }

    /** @return iterable<string, array{instance: string, claim: string, usesIdToken: bool}> */
    public static function openidAssociations(): iterable
    {
        yield 'CATP other email lookup' => ['instance' => 'catp', 'claim' => 'other email', 'usesIdToken' => false];

        yield 'CATP ID token association' => ['instance' => 'catp', 'claim' => 'subject', 'usesIdToken' => true];

        yield 'standard subject fallback' => ['instance' => 'dev', 'claim' => 'sub', 'usesIdToken' => false];
    }

    /** @dataProvider franceConnectMappings */
    public function testFranceConnectCallbackMapsOnlyAllowedClaimsAndPreservesTheLocalProfile(bool $existing, ?string $preferredUsername): void
    {
        $email = $this->uniqueEmail();
        $existingId = null;
        $password = null;
        if ($existing) {
            $account = $this->account(email: $email)->setUsername(username: 'Local profile')->setDateOfBirth(dateOfBirth: new \DateTime(datetime: '1990-10-10 00:00:00'));
            $existingId = $account->getId();
            $password = $account->getPassword();
            $this->em->flush();
        }
        $this->configureProvider(provider: 'franceconnect', email: $email);
        $configuration = $this->em->getRepository(FranceConnectSSOConfiguration::class)->find(id: 'franceConnect');
        $configuration->setAllowedData(allowedData: ['given_name' => true, 'family_name' => true, 'birthdate' => !$existing, 'gender' => true, 'email' => true, 'preferred_username' => null !== $preferredUsername]);
        $this->em->flush();
        $this->providerResponses['/franceconnect/userinfo'] = ['sub' => $this->providerSubject, 'given_name' => 'tOTO', 'family_name' => 'ala', 'email' => $email, 'birthdate' => '1992-12-12', 'gender' => 'male', 'preferred_username' => $preferredUsername];

        $this->completeLogin(provider: 'franceconnect');

        $account = $this->providerAccount(field: 'franceConnectId');
        self::assertSame('tOTO', $account->getFirstName());
        self::assertSame('ala', $account->getLastName());
        self::assertSame($existing ? 'Local profile' : ($preferredUsername ?? 'tOTO ala'), $account->getUsername());
        self::assertSame('m', $account->getGender());
        self::assertSame($email, $account->getEmail());
        self::assertSame($existing ? '1990-10-10' : '1992-12-12', $account->getDateOfBirth()?->format(format: 'Y-m-d'));
        if ($existing) {
            self::assertSame($existingId, $account->getId());
            self::assertSame($password, $account->getPassword());
        }
        $this->assertViewer(authenticated: true, userId: $account->getId());
    }

    /** @return iterable<string, array{bool, ?string}> */
    public static function franceConnectMappings(): iterable
    {
        yield 'generated display name' => [false, null];

        yield 'preferred username' => [false, 'toto_fc_username'];

        yield 'local profile and disabled birthday claim preserved' => [true, 'toto_fc_username'];
    }

    /** @dataProvider franceConnectAssociationEmails */
    public function testFranceConnectAssociationAcceptsTheSameEmailAndPreservesTheLocalAccount(bool $v2, bool $differentCasing): void
    {
        $account = $this->account()->setUsername(username: 'Local profile');
        $id = $account->getId();
        $email = $account->getEmail();
        $password = $account->getPassword();
        $neighbor = $this->account();
        $neighborId = $neighbor->getId();
        $this->em->flush();
        $this->configureProvider(provider: 'franceconnect', email: $differentCasing ? strtoupper(string: (string) $email) : $email, v2: $v2);
        $this->browser->loginUser(user: $account);

        $this->browser->request(method: 'GET', uri: '/profile/franceconnect/associate');
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $this->browser->followRedirect();
        self::assertResponseStatusCodeSame(expectedCode: 302);
        $authorizationUrl = $this->browser->getResponse()->headers->get(key: 'Location');
        parse_str(string: (string) parse_url(url: (string) $authorizationUrl, component: \PHP_URL_QUERY), result: $parameters);
        self::assertSame('https://capco.test/login/service/franceconnect', $parameters['redirect_uri']);
        self::assertIsString($parameters['nonce']);
        self::assertIsString($parameters['state']);
        $this->setProviderNonce(nonce: $parameters['nonce']);
        $crawler = $this->browser->request(method: 'GET', uri: '/login/service/franceconnect?' . http_build_query(data: [
            'code' => 'authorization-code',
            'state' => $parameters['state'],
        ]));
        self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        $this->browser->submit(form: $crawler->filter(selector: 'form')->form());
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        self::assertSame('https://capco.test/profile/franceconnect/association-return?_locale=fr-FR', $this->browser->getResponse()->headers->get(key: 'Location'));
        self::assertSame([], $this->browser->getRequest()->getSession()->getFlashBag()->peek('danger'));
        $this->browser->followRedirect();
        self::assertSame('https://capco.test/profile/edit-profile#account', $this->browser->getResponse()->headers->get(key: 'Location'));

        $account = $this->reload(id: $id);
        self::assertSame($this->providerSubject, $account->getFranceConnectId());
        self::assertSame('provider-access-token', $account->getFranceConnectAccessToken());
        self::assertSame($this->providerResponses[$v2 ? '/api/v2/token' : '/franceconnect/token']['id_token'], $account->getFranceConnectIdToken());
        self::assertSame($email, $account->getEmail());
        self::assertSame('Local profile', $account->getUsername());
        self::assertSame($password, $account->getPassword());
        self::assertNull($this->reload(id: $neighborId)->getFranceConnectId());
        $this->assertViewer(authenticated: true, userId: $id);
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function franceConnectAssociationEmails(): iterable
    {
        yield 'FranceConnect v1 identical email' => [false, false];

        yield 'FranceConnect v1 different email casing' => [false, true];

        yield 'FranceConnect v2 identical email' => [true, false];

        yield 'FranceConnect v2 different email casing' => [true, true];
    }

    public function testFranceConnectAssociationWithAnotherEmailPreservesBothAccountsAndRequestsProviderLogout(): void
    {
        $current = $this->account();
        $currentId = $current->getId();
        $currentEmail = $current->getEmail();
        $currentPassword = $current->getPassword();
        $previous = $this->account()->setFranceConnectId(franceConnectId: $this->providerSubject)->setFranceConnectAccessToken(accessToken: 'previous-token');
        $previousId = $previous->getId();
        $previousEmail = $previous->getEmail();
        $this->em->flush();
        $this->configureProvider(provider: 'franceconnect', email: $previousEmail);

        $this->associateProvider(provider: 'franceconnect', current: $current);

        $current = $this->reload(id: $currentId);
        self::assertNull($current->getFranceConnectId());
        self::assertNull($current->getFranceConnectAccessToken());
        self::assertSame($currentEmail, $current->getEmail());
        self::assertSame($currentPassword, $current->getPassword());
        $previous = $this->reload(id: $previousId);
        self::assertSame($this->providerSubject, $previous->getFranceConnectId());
        self::assertSame('previous-token', $previous->getFranceConnectAccessToken());
        self::assertSame($previousEmail, $previous->getEmail());
        $this->assertViewer(authenticated: true, userId: $currentId);
        self::assertNotEmpty($this->browser->getRequest()->getSession()->getFlashBag()->peek('danger'));
        $this->browser->request(method: 'GET', uri: '/projects');
        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $location = (string) $this->browser->getResponse()->headers->get(key: 'Location');
        self::assertSame('https://provider.test/franceconnect/logout', strtok(string: $location, token: '?'));
        parse_str(string: (string) parse_url(url: $location, component: \PHP_URL_QUERY), result: $parameters);
        self::assertSame('https://capco.test/', $parameters['post_logout_redirect_uri']);
        self::assertSame($this->providerResponses['/franceconnect/token']['id_token'], $parameters['id_token_hint']);
    }

    public function testExpiredFranceConnectProviderResponseDoesNotAssociateTheAccount(): void
    {
        $account = $this->account();
        $id = $account->getId();
        $email = $account->getEmail();
        $password = $account->getPassword();
        $this->configureProvider(provider: 'franceconnect', email: $email);
        $this->providerResponses['/franceconnect/userinfo']['status'] = 'fail';
        $this->providerResponses['/franceconnect/userinfo']['message'] = 'token_not_found_or_expired';

        $this->associateProvider(provider: 'franceconnect', current: $account);

        $account = $this->reload(id: $id);
        self::assertNull($account->getFranceConnectId());
        self::assertNull($account->getFranceConnectAccessToken());
        self::assertSame($email, $account->getEmail());
        self::assertSame($password, $account->getPassword());
        self::assertCount(0, $account->getUserGroups());
        self::assertNotEmpty($this->browser->getRequest()->getSession()->getFlashBag()->peek('danger'));
        $this->assertViewer(authenticated: true, userId: $id);
    }

    /**
     * @dataProvider publicFranceConnectMappings
     *
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Uses a kernel to obtain the real authentication service for its public mapping rule; no persistence is claimed.
     */
    public function testPublicFranceConnectMappingPreservesLocalValuesAndGeneratesTheDisplayName(bool $existing, bool $preferredUsername): void
    {
        $user = new User();
        if ($existing) {
            $user->setEmail(email: 'local@example.test')->setUsername(username: 'Local profile')->setDateOfBirth(dateOfBirth: new \DateTime(datetime: '1990-10-10 00:00:00'));
        }
        $response = $this->createStub(UserResponseInterface::class);
        $response->method('getData')->willReturn(['given_name' => 'tOTO', 'family_name' => 'ala', 'email' => 'provider@example.test', 'birthdate' => '1992-12-12', 'gender' => 'male', 'preferred_username' => 'provider_username']);

        $mapped = self::getContainer()->get(id: OauthUserProvider::class)->mapFranceConnectData($user, $response, ['given_name' => true, 'family_name' => true, 'birthdate' => !$existing, 'gender' => true, 'email' => true, 'preferred_username' => $preferredUsername]);

        self::assertSame($user, $mapped);
        self::assertSame('tOTO', $user->getFirstName());
        self::assertSame('ala', $user->getLastName());
        self::assertSame($existing ? 'Local profile' : ($preferredUsername ? 'provider_username' : 'ala tOTO'), $user->getUsername());
        self::assertSame($preferredUsername ? 'provider_username' : null, $user->getUsageLastname());
        self::assertNull($user->getUsageFirstname());
        self::assertSame(match (true) {
            $existing => ['given_name', 'family_name', 'preferred_username'],
            $preferredUsername => ['given_name', 'family_name', 'preferred_username', 'birthdate'],
            default => ['given_name', 'family_name', 'birthdate'],
        }, $user->getFranceConnectData());
        self::assertSame($existing ? 'local@example.test' : 'provider@example.test', $user->getEmail());
        self::assertSame('m', $user->getGender());
        self::assertSame($existing ? '1990-10-10' : '1992-12-12', $user->getDateOfBirth()?->format(format: 'Y-m-d'));
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function publicFranceConnectMappings(): iterable
    {
        yield 'generated display name' => [false, false];

        yield 'preferred username' => [false, true];

        yield 'local email, display name and birthday preserved' => [true, true];
    }

    /**
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Characterizes a malformed response rejected before the HTTP callback; invokes the public provider directly with real persistence.
     */
    public function testMalformedFranceConnectResponseWithoutTokenOrSubjectStillCreatesAnAccount(): void
    {
        $email = $this->uniqueEmail();
        $this->configureProvider(provider: 'franceconnect', email: $email);
        $parameters = $this->beginLogin(provider: 'franceconnect');
        $this->setProviderNonce(nonce: $parameters['nonce']);
        $this->browser->getRequest()->query->set(key: 'state', value: $parameters['state']);
        $response = $this->createStub(UserResponseInterface::class);
        $response->method('getResourceOwner')->willReturn(self::getContainer()->get(id: 'hwi_oauth.resource_owner.franceconnect'));
        $token = $this->createStub(OAuthToken::class);
        $token->method('getRawToken')->willReturn(['id_token' => $this->providerResponses['/franceconnect/token']['id_token']]);
        $response->method('getOAuthToken')->willReturn($token);
        $response->method('getData')->willReturn(['given_name' => 'Jean Jacques', 'family_name' => 'GoldMan', 'email' => $email, 'preferred_username' => 'JJ']);
        $response->method('getEmail')->willReturn($email);
        $response->method('getNickname')->willReturn('JJ');

        $requests = self::getContainer()->get(id: RequestStack::class);
        $requests->push($this->browser->getRequest());
        $tokens = self::getContainer()->get(id: TokenStorageInterface::class);
        $originalToken = $tokens->getToken();
        $tokens->setToken(null);
        $this->unlinkedProviderEmails[] = $email;

        try {
            $account = self::getContainer()->get(id: OauthUserProvider::class)->loadUserByOAuthUserResponse($response);
        } finally {
            $tokens->setToken($originalToken);
            $requests->pop();
        }

        self::assertInstanceOf(User::class, $account);
        $account = $this->reload(id: $account->getId());
        self::assertSame($email, $account->getEmail());
        self::assertNull($account->getFranceConnectId());
        self::assertNull($account->getFranceConnectAccessToken());
        self::assertSame('Jean Jacques', $account->getFirstName());
        self::assertSame('GoldMan', $account->getLastName());
    }

    private function completeLogin(string $provider): void
    {
        $parameters = $this->beginLogin(provider: $provider);
        $this->setProviderNonce(nonce: $parameters['nonce']);
        $this->browser->request(method: 'GET', uri: '/login/check-' . $provider . '?' . http_build_query(data: ['code' => 'authorization-code', 'state' => $parameters['state'], '_destination' => '/projects']));
        self::assertSame(302, $this->browser->getResponse()->getStatusCode(), (string) $this->browser->getResponse()->getContent());
        self::assertSame('https://capco.test/projects', $this->browser->getResponse()->headers->get(key: 'Location'));
    }

    private function associateProvider(string $provider, User $current): void
    {
        $this->browser->loginUser(user: $current);
        $parameters = $this->beginLogin(provider: $provider, association: true);
        $this->setProviderNonce(nonce: $parameters['nonce']);
        $crawler = $this->browser->request(method: 'GET', uri: '/login/service/' . $provider . '?' . http_build_query(data: ['code' => 'authorization-code', 'state' => $parameters['state']]));
        self::assertSame(200, $this->browser->getResponse()->getStatusCode(), (string) $this->browser->getResponse()->getContent());
        // Submit the real confirmation form, including the CSRF token supplied over HTTP.
        $this->browser->submit(form: $crawler->filter(selector: 'form')->form());
        self::assertSame(302, $this->browser->getResponse()->getStatusCode(), (string) $this->browser->getResponse()->getContent());
        self::assertSame('/projects', $this->browser->getResponse()->headers->get(key: 'Location'));
    }

    private function providerAccount(string $field): User
    {
        $this->em->clear();
        $accounts = $this->em->getRepository(User::class)->findBy(criteria: [$field => $this->providerSubject]);
        self::assertCount(1, $accounts);

        return $accounts[0];
    }

    /** @param array<string, mixed> $claims */
    private function unsignedClaims(array $claims): string
    {
        return base64_encode(string: '{"alg":"none"}') . '.' . base64_encode(string: json_encode(value: $claims, flags: \JSON_THROW_ON_ERROR)) . '.fixture';
    }
}
