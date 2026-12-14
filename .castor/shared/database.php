<?php

declare(strict_types=1);

namespace Capco\Castor\Database;

use function Capco\Castor\application;
use function Castor\io;

function generate(string $environment = 'dev', bool $verbose = false): void
{
    if (!\in_array(needle: $environment, haystack: ['dev', 'test', 'prod'], strict: true)) {
        throw new \InvalidArgumentException(message: "Local database generation only supports 'dev', 'test' and 'prod'.");
    }

    application(command: 'rm -rf public/media/* && mkdir -p public/media && chown -R capco:capco public/media', user: 'root');

    $command = sprintf(
        'php -d memory_limit=-1 bin/console capco:reinit --force --env=%s',
        escapeshellarg(arg: $environment),
    );

    if ($verbose) {
        $command .= ' --verbose';
    }

    application(command: $command);
}

function importbdd(): void
{
    application(command: 'cat dump.sql | mysql -u root symfony');
}

function mysql(): void
{
    application(command: 'mysql -u root -h 127.0.0.1 symfony', interactive: true);
}

function reset(string $environment = 'dev'): void
{
    \Capco\Castor\App\validateEnvironment(environment: $environment);
    generate(environment: $environment, verbose: io()->isVerbose());
}

function migrate(string $environment = 'dev'): void
{
    \Capco\Castor\App\console(commandName: 'doctrine:migration:migrate', environment: $environment);
}

function resetElasticsearch(string $environment = 'dev'): void
{
    \Capco\Castor\App\validateEnvironment(environment: $environment);
    \Capco\Castor\App\console(commandName: 'capco:es:create', environment: $environment);
    \Capco\Castor\App\console(commandName: 'capco:es:populate', environment: $environment);
}
