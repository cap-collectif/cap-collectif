<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Functional;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises password changes through HTTP with fresh database reads, transactional cleanup and external boundary doubles.
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class UserPasswordPersistenceTest extends AccountWebTestCase
{
    public function testChangingOnlyThePlainPasswordPersistsTheNewHash(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $user = $this->reload(id: $id);
        $previousHash = $user->getPassword();
        $unchangedUser = $this->account();
        $unchangedId = $unchangedUser->getId();
        $unchangedHash = $unchangedUser->getPassword();

        $this->browser->loginUser(user: $user, firewallContext: 'main');
        $payload = $this->graphql(query: 'mutation($input: UpdateProfilePasswordInput!) { updateProfilePassword(input: $input) { user { id } error } }', variables: [
            'input' => ['current_password' => self::PASSWORD, 'new_password' => 'Changed456!'],
        ])['updateProfilePassword'];
        self::assertNull($payload['error']);

        $persisted = $this->reload(id: $id);
        self::assertNotSame($previousHash, $persisted->getPassword());
        self::assertTrue(password_verify(password: 'Changed456!', hash: (string) $persisted->getPassword()));
        self::assertFalse(password_verify(password: self::PASSWORD, hash: (string) $persisted->getPassword()));
        self::assertSame($unchangedHash, $this->reload(id: $unchangedId)->getPassword());

        $this->assertViewer(authenticated: true, accountId: $id);
        self::assertSame($persisted->getPassword(), $this->reload(id: $id)->getPassword());
    }
}
