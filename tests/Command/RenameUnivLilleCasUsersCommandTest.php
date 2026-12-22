<?php

declare(strict_types=1);

namespace Capco\Tests\Command;

use Capco\UserBundle\Entity\User;
use Symfony\Component\Console\Command\Command;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Tests the registered command against transactional accounts with isolated instance settings.
 */
final class RenameUnivLilleCasUsersCommandTest extends DatabaseCommandTestCase
{
    private const COMMAND = 'capco:univ-lille:rename-cas-users';

    public function testPreviewAndApplyPreserveCustomizedNamesAndCasIdentity(): void
    {
        $_ENV['SYMFONY_INSTANCE_NAME'] = 'univ-lille';
        $command = $this->createCommandTester(commandName: self::COMMAND);
        self::assertSame(Command::SUCCESS, $command->execute(input: []));
        self::assertSame(1, preg_match(pattern: '/^Eligible accounts: (\d+)$/D', subject: trim(string: $command->getDisplay()), matches: $matches));
        $expectedCount = (int) $matches[1] + 1;

        $login = 'marie.dupont-' . bin2hex(string: random_bytes(length: 5));
        $original = $this->account(login: $login, username: $login);
        $edited = $this->account(login: "edited-{$login}", username: "Edited-{$login}");
        $custom = $this->account(login: "custom-{$login}", username: 'Lilas');
        $local = $this->account(login: null, username: 'Local');
        $anonymized = $this->account(login: "former-{$login}", username: "former-{$login}");
        $anonymized->setAnonymizedAt(anonymizedAt: new \DateTime());
        $deleted = $this->account(login: "deleted-{$login}", username: "deleted-{$login}");
        $deleted->setDeletedAccountAt(date: new \DateTime());
        $this->entityManager->flush();
        $originalSlug = $original->getSlug();
        $this->entityManager->clear();

        self::assertSame(Command::SUCCESS, $command->execute(input: []));
        self::assertSame("Eligible accounts: {$expectedCount}", trim(string: $command->getDisplay()));
        self::assertSame($login, $this->reload(account: $original)->getUsername());

        self::assertSame(Command::SUCCESS, $command->execute(input: ['--apply' => true]));
        self::assertSame("Renamed accounts: {$expectedCount}", trim(string: $command->getDisplay()));
        $renamed = $this->reload(account: $original);
        $username = $renamed->getUsername();
        self::assertNotNull($username);
        self::assertMatchesRegularExpression('/^[A-Z]{2}[0-9a-f]{4}$/D', $username);
        self::assertSame(strtolower(string: $username), $renamed->getUsernameCanonical());
        self::assertNotSame($originalSlug, $renamed->getSlug());
        self::assertSame($login, $renamed->getCasId());
        self::assertSame($original->getEmail(), $renamed->getEmail());
        self::assertSame($edited->getUsername(), $this->reload(account: $edited)->getUsername());
        self::assertSame('Lilas', $this->reload(account: $custom)->getUsername());
        self::assertSame('Local', $this->reload(account: $local)->getUsername());
        self::assertSame("former-{$login}", $this->reload(account: $anonymized)->getUsername());
        self::assertSame("deleted-{$login}", $this->reload(account: $deleted)->getUsername());

        self::assertSame(Command::SUCCESS, $command->execute(input: ['--apply' => true]));
        self::assertSame('Renamed accounts: 0', trim(string: $command->getDisplay()));
        self::assertSame($username, $this->reload(account: $original)->getUsername());
    }

    public function testRefusesToRenameAccountsOnAnotherInstance(): void
    {
        $_ENV['SYMFONY_INSTANCE_NAME'] = 'capcapeb';
        $command = $this->createCommandTester(commandName: self::COMMAND);
        $login = 'capeb-' . bin2hex(string: random_bytes(length: 5));
        $account = $this->account(login: $login, username: $login);
        $this->entityManager->flush();

        self::assertSame(Command::FAILURE, $command->execute(input: ['--apply' => true]));
        self::assertSame($login, $this->reload(account: $account)->getUsername());
    }

    private function account(?string $login, string $username): User
    {
        $account = (new User())->setCasId(casId: $login)->setUsername(username: $username)->setEnabled(enabled: true);
        $account->setEmail(email: bin2hex(string: random_bytes(length: 10)) . '@example.test');
        $this->entityManager->persist($account);

        return $account;
    }

    private function reload(User $account): User
    {
        $this->entityManager->clear();
        $stored = $this->entityManager->find(className: User::class, id: $account->getId());
        self::assertInstanceOf(User::class, $stored);

        return $stored;
    }
}
