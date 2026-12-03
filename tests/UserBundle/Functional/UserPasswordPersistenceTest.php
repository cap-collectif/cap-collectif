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
        $user = $this->reload($id);
        $previousHash = $user->getPassword();
        $unchangedUser = $this->account();
        $unchangedId = $unchangedUser->getId();
        $unchangedHash = $unchangedUser->getPassword();

        $this->browser->loginUser($user, 'main');
        $payload = $this->graphql('mutation($input: UpdateProfilePasswordInput!) { updateProfilePassword(input: $input) { user { id } error } }', [
            'input' => ['current_password' => self::PASSWORD, 'new_password' => 'Changed456!'],
        ])['updateProfilePassword'];
        self::assertNull($payload['error']);

        $persisted = $this->reload($id);
        self::assertNotSame($previousHash, $persisted->getPassword());
        self::assertTrue(password_verify('Changed456!', (string) $persisted->getPassword()));
        self::assertFalse(password_verify(self::PASSWORD, (string) $persisted->getPassword()));
        self::assertSame($unchangedHash, $this->reload($unchangedId)->getPassword());

        $this->assertViewer(true, $id);
        self::assertSame($persisted->getPassword(), $this->reload($id)->getPassword());
    }
}
