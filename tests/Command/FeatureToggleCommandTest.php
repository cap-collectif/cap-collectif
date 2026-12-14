<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Toggle\Manager;
use Capco\Tests\FeatureFlags\FeatureFlagsAwareTest;
use Capco\Tests\FeatureFlags\FeatureFlagsTrait;
use Qandidate\Toggle\Context;
use Qandidate\Toggle\ContextFactory;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status reference
 *
 * @phpunit-reason Exercises CLI outcomes and flag state, including idempotence and refusals, with
 * failure-safe restoration of the test feature flag preset.
 */
class FeatureToggleCommandTest extends KernelTestCase implements FeatureFlagsAwareTest
{
    use FeatureFlagsTrait;

    private Manager $featureManager;
    private Context $context;

    protected function setUp(): void
    {
        self::bootKernel();

        $featureManager = self::getContainer()->get(id: Manager::class);
        \assert(assertion: $featureManager instanceof Manager);
        $this->featureManager = $featureManager;

        $contextFactory = self::getContainer()->get(id: 'qandidate.toggle.user_context_factory');
        \assert(assertion: $contextFactory instanceof ContextFactory);
        $this->context = $contextFactory->createContext();
    }

    public function testDisableActiveFeature(): void
    {
        $this->setFeatureFlags(overrides: [Manager::zipcode_at_register => true]);

        $commandTester = $this->executeCommand(commandName: 'capco:toggle:disable');

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertFalse($this->isFeatureActive());
    }

    public function testEnableInactiveFeature(): void
    {
        $this->setFeatureFlags(overrides: [Manager::zipcode_at_register => false]);

        $commandTester = $this->executeCommand(commandName: 'capco:toggle:enable');

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertTrue($this->isFeatureActive());
    }

    public function testEnableActiveFeatureIsIdempotent(): void
    {
        $this->setFeatureFlags(overrides: [Manager::zipcode_at_register => true]);

        $commandTester = $this->executeCommand(commandName: 'capco:toggle:enable');

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertTrue($this->isFeatureActive());
        self::assertStringContainsString('already active', $commandTester->getDisplay());
    }

    public function testDisableInactiveFeatureIsIdempotent(): void
    {
        $this->setFeatureFlags(overrides: [Manager::zipcode_at_register => false]);

        $commandTester = $this->executeCommand(commandName: 'capco:toggle:disable');

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertFalse($this->isFeatureActive());
        self::assertStringContainsString('already disabled', $commandTester->getDisplay());
    }

    /**
     * @dataProvider toggleCommands
     */
    public function testUnknownFeatureFails(string $commandName): void
    {
        $commandTester = $this->executeCommand(commandName: $commandName, toggle: 'zipcode_at_registere');

        self::assertSame(1, $commandTester->getStatusCode());
        self::assertStringContainsString(
            "zipcode_at_registere feature toggle doesn't exist",
            $commandTester->getDisplay()
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public function toggleCommands(): iterable
    {
        yield 'enable' => ['capco:toggle:enable'];

        yield 'disable' => ['capco:toggle:disable'];
    }

    private function executeCommand(
        string $commandName,
        string $toggle = Manager::zipcode_at_register
    ): CommandTester {
        $application = new Application(kernel: self::$kernel);
        $commandTester = new CommandTester(command: $application->find(name: $commandName));
        $commandTester->execute(input: ['toggle' => $toggle]);

        return $commandTester;
    }

    private function isFeatureActive(): bool
    {
        return $this->featureManager
            ->getToggleManager()
            ->active(name: Manager::zipcode_at_register, context: $this->context)
        ;
    }
}
