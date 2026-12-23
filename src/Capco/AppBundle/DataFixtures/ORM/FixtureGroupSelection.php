<?php

declare(strict_types=1);

namespace Capco\AppBundle\DataFixtures\ORM;

use Symfony\Component\Console\Event\ConsoleCommandEvent;

/**
 * Capco commands pass the group explicitly. Direct console calls to
 * doctrine:fixtures:load would otherwise load every group by default.
 * QA loads Dev first, then appends Qa in a separate invocation.
 */
final class FixtureGroupSelection
{
    public function __construct(private readonly string $environment) {}

    public function __invoke(ConsoleCommandEvent $event): void
    {
        $command = $event->getCommand();
        if ('doctrine:fixtures:load' !== $command?->getName()) {
            return;
        }

        $groups = $event->getInput()->getOption(name: 'group');
        if (\count(value: $groups) > 1) {
            throw new \InvalidArgumentException(message: 'Load one fixture group at a time. Use --append for the next group.');
        }

        // Changing the default preserves an explicit --group supplied by the caller.
        $command->getDefinition()->getOption(name: 'group')->setDefault(default: [self::forEnvironment(environment: $this->environment)]);
    }

    public static function forEnvironment(string $environment): string
    {
        return match ($environment) {
            'prod', 'qa', 'benchmark' => $environment,
            default => 'dev',
        };
    }
}
