<?php

namespace Capco\Tests\Mutation;

use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Security\Http\Logout\Handler\FranceConnectLogoutHandler;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the HTTP mutation and real logout URL generation, then reloads persisted identities.
 */
final class RemoveSsoConnectionMutationTest extends IdentityWebTestCase
{
    private const MUTATION = 'mutation($input: RemoveSsoInput!) { removeSso(input: $input) { viewer { id } redirectUrl } }';

    public function testFranceConnectDissociationClearsIdentityAndRedirectsThroughProviderLogout(): void
    {
        $viewer = $this->account();
        $id = $viewer->getId();
        $viewer->setFranceConnectId(franceConnectId: 'fc-id');
        $viewer->setFranceConnectAccessToken(accessToken: 'fc-access-token');
        $viewer->setFranceConnectIdToken(franceConnectIdToken: 'fc-id-token');
        $viewer->setFirstname(firstname: 'Jane');
        $viewer->setLastname(lastname: 'Doe');
        $viewer->setCity(city: 'Paris');
        $viewer->setZipCode(zipCode: '75000');
        $viewer->setBirthPlace(birthPlace: 'Paris');
        $viewer->setGender(gender: 'f');
        $viewer->setAddress(address: '1 rue de Paris');
        $viewer->setAddress2(address2: 'Bat A');
        $viewer->setDateOfBirth(dateOfBirth: new \DateTime(datetime: '1990-01-01'));
        $neighbor = $this->account()->setFranceConnectId(franceConnectId: 'other-fc-id');
        $neighborId = $neighbor->getId();
        $this->em->flush();
        $this->browser->loginUser(user: $viewer, firewallContext: 'main');

        $payload = $this->graphql(query: self::MUTATION, variables: ['input' => ['service' => 'FRANCE_CONNECT']])['removeSso'];

        self::assertSame(base64_encode(string: 'User:' . $id), $payload['viewer']['id']);
        parse_str(string: (string) parse_url(url: (string) $payload['redirectUrl'], component: \PHP_URL_QUERY), result: $logoutParameters);
        self::assertSame('fc-id-token', $logoutParameters['id_token_hint']);
        self::assertSame('https://capco.test/', $logoutParameters['post_logout_redirect_uri']);
        $persisted = $this->reload(id: $id);
        self::assertNull($persisted->getFranceConnectId());
        self::assertNull($persisted->getFranceConnectAccessToken());
        self::assertNull($persisted->getFranceConnectIdToken());
        self::assertNull($persisted->getFirstname());
        self::assertNull($persisted->getLastname());
        self::assertNull($persisted->getCity());
        self::assertNull($persisted->getZipCode());
        self::assertNull($persisted->getBirthPlace());
        self::assertNull($persisted->getDateOfBirth());
        self::assertNull($persisted->getGender());
        self::assertNull($persisted->getAddress());
        self::assertNull($persisted->getAddress2());
        self::assertSame('other-fc-id', $this->reload(id: $neighborId)->getFranceConnectId());
        $session = $this->browser->getRequest()->getSession();
        self::assertSame('https://capco.test/profile/edit-profile#account', $session->get(name: FranceConnectLogoutHandler::SESSION_AFTER_LOGOUT_REDIRECT_URL_KEY));
        self::assertNull($session->get(name: FranceConnectLogoutHandler::SESSION_LOGOUT_REQUIRED_KEY));
        self::assertNull($session->get(name: FranceConnectLogoutHandler::SESSION_ID_TOKEN_KEY));
    }

    public function testAnonymousRequestCannotRemoveASsoConnection(): void
    {
        $viewer = $this->account()->setFranceConnectId(franceConnectId: 'fc-id');
        $id = $viewer->getId();
        $this->em->flush();

        $response = $this->graphResponse(query: self::MUTATION, variables: ['input' => ['service' => 'FRANCE_CONNECT']]);

        self::assertSame('Access denied to this field.', $response['errors'][0]['message']);
        self::assertSame('fc-id', $this->reload(id: $id)->getFranceConnectId());
        self::assertSame([], $this->messages);
    }
}
