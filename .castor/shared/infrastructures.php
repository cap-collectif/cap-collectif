<?php

declare(strict_types=1);

namespace Capco\Castor\Infrastructures;

use function Capco\Castor\compose;
use function Castor\run;

function ensureDockerIsRunning(): void
{
    if ('Darwin' === \PHP_OS_FAMILY) {
        run(['sh', '-c', 'if docker info >/dev/null 2>&1; then exit 0; fi; open -a Docker; attempt=0; while [ "$attempt" -lt 30 ]; do if docker info >/dev/null 2>&1; then exit 0; fi; attempt=$((attempt + 1)); sleep 2; done; echo "Docker Desktop did not become ready within 60 seconds." >&2; exit 1']);

        return;
    }

    run(['docker', 'info']);
}

function build(bool $noCache = false, string $environment = 'local'): void
{
    ensureDockerIsRunning();

    $buildArguments = ['build'];

    if ($noCache) {
        $buildArguments[] = '--no-cache';
    }

    compose(arguments: $buildArguments, environment: $environment);
    compose(arguments: ['pull'], environment: $environment);
}

function up(bool $forceRecreate = false, bool $noCache = false, bool $buildAtUp = false, string $environment = 'local'): void
{
    ensureDockerIsRunning();

    if ($buildAtUp) {
        $buildArguments = ['build'];

        if ($noCache) {
            $buildArguments[] = '--no-cache';
        }

        compose(arguments: $buildArguments, environment: $environment);
    }

    $upArguments = ['up', '--remove-orphans', '-d'];

    if ($forceRecreate) {
        $upArguments[] = '--force-recreate';
    }

    compose(arguments: $upArguments, environment: $environment);
}

function stop(string $environment = 'local'): void
{
    compose(arguments: ['stop'], environment: $environment);
}

function recreate(bool $noCache = false): void
{
    build(noCache: $noCache);
    up(forceRecreate: true);
}

function restart(string $environment = 'local'): void
{
    compose(arguments: ['restart'], environment: $environment);
}

function down(string $environment = 'local'): void
{
    ensureDockerIsRunning();

    compose(arguments: ['down', '--remove-orphans'], environment: $environment);
}

function destroy(string $environment = 'local', bool $removeImages = false): void
{
    ensureDockerIsRunning();

    $arguments = ['down', '--remove-orphans', '--volumes'];

    if ($removeImages) {
        $arguments[] = '--rmi';
        $arguments[] = 'all';
    }

    compose(arguments: $arguments, environment: $environment);
}

function ps(): void
{
    compose(arguments: ['ps']);
}

function logs(string $containers = ''): void
{
    $arguments = ['logs'];
    $containerNames = preg_split(pattern: '/\s+/', subject: trim(string: $containers), limit: -1, flags: \PREG_SPLIT_NO_EMPTY);

    if (false !== $containerNames) {
        $arguments = [...$arguments, ...$containerNames];
    }

    compose(arguments: $arguments);
}
