<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Repository\PublicApiTokenRepository;
use Capco\UserBundle\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @internal
 *
 * @coversNothing
 */
class CreatePublicApiTokenCommandTest extends KernelTestCase
{
    private const COMMAND = 'capco:api:create-token';
    private const EXISTING_USER_EMAIL = 'lbrunet@cap-collectif.com';
    private const NON_EXISTING_USER_EMAIL = 'nonexistent@example.com';

    private CommandTester $commandTester;
    private PublicApiTokenRepository $tokenRepository;
    private UserRepository $userRepository;

    protected function setUp(): void
    {
        self::bootKernel();

        $application = new Application(kernel: self::$kernel);
        $command = $application->find(name: self::COMMAND);
        $this->commandTester = new CommandTester(command: $command);

        $container = self::getContainer();

        $tokenRepository = $container->get(id: PublicApiTokenRepository::class);
        \assert(assertion: $tokenRepository instanceof PublicApiTokenRepository);
        $this->tokenRepository = $tokenRepository;

        $userRepository = $container->get(id: UserRepository::class);
        \assert(assertion: $userRepository instanceof UserRepository);
        $this->userRepository = $userRepository;
    }

    /**
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Creates persisted API tokens without rolling back or deleting the tokens after the
     * scenario.
     */
    public function testCreateTokenForExistingUser(): void
    {
        $user = $this->userRepository->findOneByEmail(email: self::EXISTING_USER_EMAIL);
        $this->assertNotNull($user, 'Test user should exist in fixtures');

        $tokensBefore = [...$this->tokenRepository->findPublicApiTokensByUser(user: $user)];
        $countBefore = \count(value: $tokensBefore);

        $this->commandTester->execute(input: [
            'userEmail' => self::EXISTING_USER_EMAIL,
        ]);

        $this->assertSame(0, $this->commandTester->getStatusCode());

        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('Successfully generated token:', $output);

        $tokensAfter = [...$this->tokenRepository->findPublicApiTokensByUser(user: $user)];
        $countAfter = \count(value: $tokensAfter);

        $this->assertSame($countBefore + 1, $countAfter, 'A new token should have been created');
    }

    /**
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Creates persisted API tokens without rolling back or deleting the tokens after the
     * scenario.
     */
    public function testCreateTokenGeneratesValidHexToken(): void
    {
        $this->commandTester->execute(input: [
            'userEmail' => self::EXISTING_USER_EMAIL,
        ]);

        $output = $this->commandTester->getDisplay();

        preg_match(pattern: '/Successfully generated token: ([a-f0-9]+)/', subject: $output, matches: $matches);
        $this->assertNotEmpty($matches[1], 'Token should be captured from output');
        $this->assertSame(32, \strlen(string: $matches[1]), 'Token should be 32 hex characters (16 bytes)');
    }

    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks the real CLI refusal and exit code for an absent user without creating a token.
     */
    public function testCreateTokenForNonExistingUserFails(): void
    {
        $this->commandTester->execute(input: [
            'userEmail' => self::NON_EXISTING_USER_EMAIL,
        ]);

        $this->assertSame(1, $this->commandTester->getStatusCode());

        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString(self::NON_EXISTING_USER_EMAIL, $output);
    }
}
