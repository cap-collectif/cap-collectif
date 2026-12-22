<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Entity\SSO\FranceConnectSSOConfiguration;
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
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class UpdateProfilePersonalDataMutationTest extends IdentityWebTestCase
{
    public function testRejectedPhoneChangeIsDiscardedBeforeTheNextProfileUpdate(): void
    {
        $viewer = $this->account()->setPhone(phone: '+33612345678')->setPhoneConfirmed(phoneConfirmed: true);
        $this->em->flush();
        $this->login(email: $viewer->getEmail());

        $result = $this->graphql(query: <<<'GRAPHQL'
            mutation {
                rejected: updateProfilePersonalData(input: {phone: "+33687654321", userIdentificationCode: "unknown"}) {
                    errorCode
                    user { phone phoneConfirmed }
                }
                accepted: updateProfilePersonalData(input: {firstname: "Updated"}) {
                    errorCode
                }
            }
            GRAPHQL);

        self::assertSame('BAD_CODE', $result['rejected']['errorCode']);
        self::assertNull($result['accepted']['errorCode']);
        $persisted = $this->reload(id: $viewer->getId());
        self::assertSame('Updated', $persisted->getFirstname());
        self::assertSame('+33612345678', $persisted->getPhone());
        self::assertTrue($persisted->isPhoneConfirmed());
        self::assertSame(['phone' => '+33612345678', 'phoneConfirmed' => true], $result['rejected']['user']);
    }

    /** @dataProvider franceConnectEdits */
    public function testFranceConnectIdentityRequiresAnAdministrativeOverride(string $role, bool $includeUserId, bool $canOverride): void
    {
        $this->setFeatureFlags(overrides: ['login_franceconnect' => true]);
        $configuration = $this->em->getRepository(FranceConnectSSOConfiguration::class)->find(id: 'franceConnect');
        self::assertNotNull($configuration);
        $configuration->setAllowedData(allowedData: ['given_name' => true, 'family_name' => true, 'birthdate' => true]);
        $viewer = $this->account();
        $viewer->addRole(role: $role);
        $viewer->setFirstname(firstname: 'Certified')->setLastname(lastname: 'Identity')->setDateOfBirth(dateOfBirth: new \DateTime(datetime: '1990-01-01'));
        $viewer->setFranceConnectId(franceConnectId: 'review-' . $viewer->getId())->setFranceConnectData(franceConnectData: ['given_name', 'family_name', 'birthdate']);
        $viewerId = $viewer->getId();
        $this->em->flush();
        $this->login(email: $viewer->getEmail());
        $input = ['firstname' => 'Changed', 'lastname' => 'Name', 'dateOfBirth' => '2000-02-02'];
        if ($includeUserId) {
            $input['userId'] = GlobalId::toGlobalId(type: 'User', id: $viewerId);
        }

        $result = $this->graphql(query: 'mutation($input: UpdateProfilePersonalDataInput!) { updateProfilePersonalData(input: $input) { errorCode } }', variables: ['input' => $input]);

        self::assertNull($result['updateProfilePersonalData']['errorCode']);
        $viewer = $this->reload(id: $viewerId);
        self::assertSame($canOverride ? 'Changed' : 'Certified', $viewer->getFirstname());
        self::assertSame($canOverride ? 'Name' : 'Identity', $viewer->getLastname());
        self::assertSame($canOverride ? '2000-02-02' : '1990-01-01', $viewer->getDateOfBirth()->format(format: 'Y-m-d'));
        self::assertSame($canOverride ? [] : ['given_name', 'family_name', 'birthdate'], $viewer->getFranceConnectData());
    }

    /** @return iterable<string, array{string, bool, bool}> */
    public static function franceConnectEdits(): iterable
    {
        yield 'user without id' => ['ROLE_USER', false, false];

        yield 'user with own id' => ['ROLE_USER', true, false];

        yield 'admin self-service' => ['ROLE_ADMIN', false, false];

        yield 'admin explicit override' => ['ROLE_ADMIN', true, true];

        yield 'super admin explicit override' => ['ROLE_SUPER_ADMIN', true, true];
    }

    /** @dataProvider identities */
    public function testPersonalDataAuthorizationProtectsOtherAccounts(string $role, bool $self, bool $allowed): void
    {
        $viewer = $this->account();
        $viewer->addRole(role: $role);
        $viewerId = $viewer->getId();
        $viewerName = $viewer->getUsername();
        $target = $self ? $viewer : $this->account();
        $targetId = $target->getId();
        $original = $target->getUsername();
        $this->em->flush();
        $this->login(email: $viewer->getEmail());
        $result = $this->graphResponse(query: 'mutation($input: UpdateProfilePersonalDataInput!) { updateProfilePersonalData(input: $input) { user { id } errorCode } }', variables: ['input' => ['userId' => GlobalId::toGlobalId(type: 'User', id: $targetId), 'username' => 'Updated name']]);
        if ($allowed) {
            self::assertArrayNotHasKey('errors', $result);
            self::assertNull($result['data']['updateProfilePersonalData']['errorCode']);
            self::assertSame(GlobalId::toGlobalId(type: 'User', id: $targetId), $result['data']['updateProfilePersonalData']['user']['id']);
            self::assertSame('Updated name', $this->reload(id: $targetId)->getUsername());
        } else {
            self::assertSame('Only a SUPER_ADMIN can edit data from another user. Or the account owner', $result['errors'][0]['message']);
            self::assertSame($original, $this->reload(id: $targetId)->getUsername());
        }
        if (!$self) {
            self::assertSame($viewerName, $this->reload(id: $viewerId)->getUsername());
        }
    }

    /** @return iterable<string, array{string, bool, bool}> */
    public static function identities(): iterable
    {
        yield 'admin self' => ['ROLE_ADMIN', true, true];

        yield 'super admin self' => ['ROLE_SUPER_ADMIN', true, true];

        yield 'super admin other' => ['ROLE_SUPER_ADMIN', false, true];

        yield 'admin other refused' => ['ROLE_ADMIN', false, false];

        yield 'user self' => ['ROLE_USER', true, true];

        yield 'user other refused' => ['ROLE_USER', false, false];
    }

    public function testOmittingTheUserIdUpdatesOnlyTheViewersPersonalData(): void
    {
        $viewer = $this->account()->setPhone(phone: '+33612345678')->setPhoneConfirmed(phoneConfirmed: true);
        $viewerId = $viewer->getId();
        $neighbor = $this->account();
        $neighborId = $neighbor->getId();
        $neighborName = $neighbor->getUsername();
        $neighborEmail = $neighbor->getEmail();
        $newEmail = $this->uniqueEmail();
        $this->em->flush();
        $this->login(email: $viewer->getEmail());

        $result = $this->graphql(query: 'mutation($input: UpdateProfilePersonalDataInput!) { updateProfilePersonalData(input: $input) { user { id } errorCode } }', variables: ['input' => ['username' => 'Updated personal data', 'email' => $newEmail]])['updateProfilePersonalData'];

        self::assertNull($result['errorCode']);
        self::assertSame(GlobalId::toGlobalId(type: 'User', id: $viewerId), $result['user']['id']);
        $viewer = $this->reload(id: $viewerId);
        self::assertSame('Updated personal data', $viewer->getUsername());
        self::assertSame($newEmail, $viewer->getEmail());
        self::assertSame('+33612345678', $viewer->getPhone());
        self::assertTrue($viewer->isPhoneConfirmed());
        $neighbor = $this->reload(id: $neighborId);
        self::assertSame($neighborName, $neighbor->getUsername());
        self::assertSame($neighborEmail, $neighbor->getEmail());
    }
}
