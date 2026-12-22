<?php

namespace Capco\Tests\Mutation;

use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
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
 * @phpunit-reason Checks administrative phone updates through HTTP and reloads the account inside a rolled-back transaction.
 */
final class UpdateUserMutationTest extends IdentityWebTestCase
{
    /** @dataProvider phoneEdits */
    public function testConfirmationFollowsTheSavedPhone(?string $phone, ?string $expectedPhone, bool $confirmed): void
    {
        $target = $this->loginAsAdminWithConfirmedTarget();
        $result = $this->graphql(query: <<<'GRAPHQL'
            mutation ($input: UpdateUserInput!) {
                updateUser(input: $input) { validationErrors }
            }
            GRAPHQL, variables: ['input' => $this->userInput(target: $target) + ['phone' => $phone]]);

        self::assertNull($result['updateUser']['validationErrors']);
        $persisted = $this->reload(id: $target->getId());
        self::assertSame($expectedPhone, $persisted->getPhone());
        self::assertSame($confirmed, $persisted->isPhoneConfirmed());
    }

    /** @return iterable<string, array{?string, ?string, bool}> */
    public static function phoneEdits(): iterable
    {
        yield 'changed' => ['+33687654321', '+33687654321', false];

        yield 'cleared with null' => [null, null, false];

        yield 'cleared with an empty string' => ['', null, false];

        yield 'unchanged' => ['+33612345678', '+33612345678', true];
    }

    public function testRejectedPhoneChangeIsDiscardedBeforeTheNextAdminUpdate(): void
    {
        $target = $this->loginAsAdminWithConfirmedTarget();
        $input = $this->userInput(target: $target);
        $result = $this->graphql(query: <<<'GRAPHQL'
            mutation ($rejected: UpdateUserInput!, $accepted: UpdateUserInput!) {
                rejected: updateUser(input: $rejected) { validationErrors }
                accepted: updateUser(input: $accepted) { validationErrors }
            }
            GRAPHQL, variables: [
            'rejected' => $input + ['phone' => '+33687654321', 'userIdentificationCode' => 'unknown'],
            'accepted' => $input + ['firstname' => 'Updated'],
        ]);

        self::assertSame('{"userIdentificationCode":"BAD_CODE"}', $result['rejected']['validationErrors']);
        self::assertNull($result['accepted']['validationErrors']);
        $persisted = $this->reload(id: $target->getId());
        self::assertSame('Updated', $persisted->getFirstname());
        self::assertSame('+33612345678', $persisted->getPhone());
        self::assertTrue($persisted->isPhoneConfirmed());
    }

    private function loginAsAdminWithConfirmedTarget(): User
    {
        $admin = $this->account();
        $admin->addRole(role: 'ROLE_ADMIN');
        $target = $this->account()->setPhone(phone: '+33612345678')->setPhoneConfirmed(phoneConfirmed: true);
        $this->em->flush();
        $this->login(email: $admin->getEmail());

        return $target;
    }

    /** @return array{userId: string, username: string, roles: list<string>} */
    private function userInput(User $target): array
    {
        $username = $target->getUsername();
        self::assertNotNull($username);

        return [
            'userId' => GlobalId::toGlobalId(type: 'User', id: $target->getId()),
            'username' => $username,
            'roles' => ['ROLE_USER'],
        ];
    }
}
