<?php

declare(strict_types=1);

namespace Capco\Tests\Command;

use Capco\AppBundle\DataFixtures\ORM\FixtureGroupSelection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Runs the console event through Symfony without allowing a database purge.
 */
final class FixtureGroupSelectionTest extends TestCase
{
    /**
     * @dataProvider groups
     *
     * @param list<string> $groups
     */
    public function testSelectsOneGroup(string $environment, array $groups, string $expected): void
    {
        $tester = $this->application(environment: $environment);
        $input = ['command' => 'doctrine:fixtures:load'];
        if ([] !== $groups) {
            $input['--group'] = $groups;
        }

        self::assertSame(Command::SUCCESS, $tester->run(input: $input));
        self::assertSame($expected, trim(string: $tester->getDisplay()));
    }

    /** @return iterable<string, array{string, list<string>, string}> */
    public static function groups(): iterable
    {
        yield 'production' => ['prod', [], 'prod'];

        yield 'test uses development data' => ['test', [], 'dev'];

        yield 'development' => ['dev', [], 'dev'];

        yield 'QA' => ['qa', [], 'qa'];

        yield 'benchmark' => ['benchmark', [], 'benchmark'];

        yield 'explicit selection overrides the default' => ['dev', ['qa'], 'qa'];
    }

    public function testRejectsMultipleGroupsBeforeLoading(): void
    {
        $tester = $this->application(environment: 'dev');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('--append');
        $tester->run(input: ['command' => 'doctrine:fixtures:load', '--group' => ['dev', 'qa']]);
    }

    private function application(string $environment): ApplicationTester
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(eventName: ConsoleEvents::COMMAND, listener: new FixtureGroupSelection(environment: $environment));
        $application = new Application();
        $application->setAutoExit(boolean: false);
        $application->setCatchExceptions(boolean: false);
        $application->setDispatcher(dispatcher: $dispatcher);

        // Report the effective option after Symfony has bound the input again.
        $command = new Command(name: 'doctrine:fixtures:load');
        $command->addOption(name: 'group', mode: InputOption::VALUE_IS_ARRAY | InputOption::VALUE_REQUIRED);
        $command->setCode(code: static function (InputInterface $input, OutputInterface $output): int {
            $output->writeln(messages: $input->getOption(name: 'group'));

            return Command::SUCCESS;
        });
        $application->add(command: $command);

        return new ApplicationTester(application: $application);
    }
}
