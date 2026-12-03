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
        $viewer->setFranceConnectId('fc-id');
        $viewer->setFranceConnectAccessToken('fc-access-token');
        $viewer->setFranceConnectIdToken('fc-id-token');
        $viewer->setFirstname('Jane');
        $viewer->setLastname('Doe');
        $viewer->setCity('Paris');
        $viewer->setZipCode('75000');
        $viewer->setBirthPlace('Paris');
        $viewer->setGender('f');
        $viewer->setAddress('1 rue de Paris');
        $viewer->setAddress2('Bat A');
        $viewer->setDateOfBirth(new \DateTime('1990-01-01'));
        $neighbor = $this->account()->setFranceConnectId('other-fc-id');
        $neighborId = $neighbor->getId();
        $this->em->flush();
        $this->browser->loginUser($viewer, 'main');

        $payload = $this->graphql(self::MUTATION, ['input' => ['service' => 'FRANCE_CONNECT']])['removeSso'];

        self::assertSame(base64_encode('User:' . $id), $payload['viewer']['id']);
        parse_str((string) parse_url((string) $payload['redirectUrl'], \PHP_URL_QUERY), $logoutParameters);
        self::assertSame('fc-id-token', $logoutParameters['id_token_hint']);
        self::assertSame('https://capco.test/', $logoutParameters['post_logout_redirect_uri']);
        $persisted = $this->reload($id);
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
        self::assertSame('other-fc-id', $this->reload($neighborId)->getFranceConnectId());
        $session = $this->browser->getRequest()->getSession();
        self::assertSame('https://capco.test/profile/edit-profile#account', $session->get(FranceConnectLogoutHandler::SESSION_AFTER_LOGOUT_REDIRECT_URL_KEY));
        self::assertNull($session->get(FranceConnectLogoutHandler::SESSION_LOGOUT_REQUIRED_KEY));
        self::assertNull($session->get(FranceConnectLogoutHandler::SESSION_ID_TOKEN_KEY));
    }

    public function testAnonymousRequestCannotRemoveASsoConnection(): void
    {
        $viewer = $this->account()->setFranceConnectId('fc-id');
        $id = $viewer->getId();
        $this->em->flush();

        $response = $this->graphResponse(self::MUTATION, ['input' => ['service' => 'FRANCE_CONNECT']]);

        self::assertSame('Access denied to this field.', $response['errors'][0]['message']);
        self::assertSame('fc-id', $this->reload($id)->getFranceConnectId());
        self::assertSame([], $this->messages);
    }
}
