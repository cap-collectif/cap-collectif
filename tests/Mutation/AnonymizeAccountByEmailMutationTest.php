<?php

namespace Capco\Tests\Mutation;

use Capco\Tests\IdentityWebTestCase;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP authorization, persisted anonymization and outbound messages with transaction cleanup.
 */
final class AnonymizeAccountByEmailMutationTest extends IdentityWebTestCase
{
    private const MUTATION = 'mutation($input: DeleteAccountByEmailInput!) { deleteAccountByEmail(input: $input) { email errorCode } }';

    /** @dataProvider emailCasing */
    public function testAdminAnonymizesTheAccountAndSchedulesRemovalOfItsOriginalEmail(bool $differentCasing): void
    {
        $admin = $this->account()->setRoles(['ROLE_ADMIN']);
        $target = $this->account();
        $targetId = $target->getId();
        $email = $target->getEmail();
        $neighbor = $this->account();
        $neighborId = $neighbor->getId();
        $neighborEmail = $neighbor->getEmail();
        $this->em->flush();
        $this->browser->loginUser($admin, 'main');

        $submittedEmail = $differentCasing ? strtoupper((string) $email) : $email;
        $payload = $this->graphql(self::MUTATION, ['input' => ['email' => $submittedEmail]])['deleteAccountByEmail'];

        self::assertSame(['email' => $submittedEmail, 'errorCode' => null], $payload);
        self::assertNull($this->reload($targetId)->getEmail());
        self::assertNotNull($this->reload($targetId)->getDeletedAccountAt());
        self::assertSame($neighborEmail, $this->reload($neighborId)->getEmail());
        self::assertContains(['type' => 'sendinblue', 'body' => ['method' => 'deleteUserFromSendInBlue', 'args' => ['email' => $email]]], $this->messages);
    }

    /** @return iterable<string, array{bool}> */
    public static function emailCasing(): iterable
    {
        yield 'original email casing' => [false];

        yield 'different email casing' => [true];
    }

    public function testRegularUserCannotAnonymizeAnotherAccount(): void
    {
        $viewer = $this->account();
        $target = $this->account();
        $id = $target->getId();
        $email = $target->getEmail();
        $this->browser->loginUser($viewer, 'main');

        $response = $this->graphResponse(self::MUTATION, ['input' => ['email' => $email]]);

        self::assertSame('Access denied to this field.', $response['errors'][0]['message']);
        self::assertSame($email, $this->reload($id)->getEmail());
        self::assertNull($this->reload($id)->getDeletedAccountAt());
        self::assertSame([], $this->messages);
    }

    public function testSuperAdminAccountCannotBeAnonymized(): void
    {
        $admin = $this->account()->setRoles(['ROLE_ADMIN']);
        $target = $this->account()->setRoles(['ROLE_SUPER_ADMIN']);
        $id = $target->getId();
        $email = $target->getEmail();
        $this->em->flush();
        $this->browser->loginUser($admin, 'main');

        $payload = $this->graphql(self::MUTATION, ['input' => ['email' => $email]])['deleteAccountByEmail'];

        self::assertSame('DELETION_DENIED', $payload['errorCode']);
        self::assertSame($email, $this->reload($id)->getEmail());
        self::assertSame([], $this->messages);
    }
}
