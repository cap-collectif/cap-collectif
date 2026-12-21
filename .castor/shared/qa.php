<?php

declare(strict_types=1);

namespace Capco\Castor\Qa;

use function Capco\Castor\application;

function resetFeatureFlags(string $overrides = '{}'): void
{
    application(command: 'php features/graphql-api/feature-flags-resetter.php ' . escapeshellarg(arg: $overrides));
}

function saveDb(): void
{
    application(command: 'mysqldump --opt -h database -u root symfony > var/db.backup');
}

function restoreDb(bool $confirm = false): void
{
    if (!$confirm) {
        throw new \InvalidArgumentException(message: 'Database restoration is destructive; pass --confirm.');
    }

    if ('1' === getenv(name: 'CI_SHARED_TEST_DATA')) {
        application(command: 'bash .circleci/profile-mysql-restore.sh');

        return;
    }

    application(command: 'mysql -h database -u root symfony < var/db.backup');
}

function purgeRabbitmq(bool $confirm = false): void
{
    if (!$confirm) {
        throw new \InvalidArgumentException(message: 'RabbitMQ purge is destructive; pass --confirm.');
    }

    application(command: 'rabbitmqctl purge_queue elasticsearch_indexation --vhost=capco', user: 'root');
}

function phpspec(string $desc = 'false'): void
{
    if ('false' === $desc) {
        application(command: 'php -d memory_limit=-1 bin/phpspec run --no-code-generation');

        return;
    }

    application(command: sprintf('php -d memory_limit=-1 bin/phpspec describe %s', escapeshellarg(arg: $desc)));
}

function phpunit(string $filter = 'false', string $tests = 'false', string $logJunit = 'false', string $testsuite = 'default'): void
{
    $command = ['php', 'scripts/qa/phpunit.php', '--testsuite=' . $testsuite];
    foreach (['filter' => $filter, 'tests' => $tests, 'log-junit' => $logJunit] as $option => $value) {
        if ('false' !== $value) {
            $command[] = '--' . $option . '=' . $value;
        }
    }
    $mappedCommand = [];

    foreach ($command as $key => $value2) {
        $mappedCommand[$key] = \escapeshellarg(arg: $value2);
    }

    application(command: implode(separator: ' ', array: $mappedCommand));
}

function saveEsSnapshot(): void
{
    application(command: 'php scripts/qa/elasticsearch-snapshot.php save' . ('1' === getenv(name: 'CI_SHARED_TEST_DATA') ? ' --shared' : ''));
}

function restoreEsSnapshot(bool $confirm): void
{
    if (!$confirm) {
        throw new \InvalidArgumentException(message: 'Elasticsearch restoration is destructive; pass --confirm.');
    }
    application(command: 'php scripts/qa/elasticsearch-snapshot.php restore --confirm' . ('1' === getenv(name: 'CI_SHARED_TEST_DATA') ? ' --shared' : ''));
}
