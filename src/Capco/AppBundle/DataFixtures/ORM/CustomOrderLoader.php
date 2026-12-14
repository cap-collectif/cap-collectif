<?php

declare(strict_types=1);

namespace Capco\AppBundle\DataFixtures\ORM;

use Fidry\AliceDataFixtures\LoaderInterface;
use Fidry\AliceDataFixtures\Persistence\PurgeMode;
use Nelmio\Alice\IsAServiceTrait;

/**
 * @final
 */
/* final */ class CustomOrderLoader implements LoaderInterface
{
    use IsAServiceTrait;

    public function __construct(
        private readonly LoaderInterface $decoratedLoader
    ) {}

    /**
     * Pre process, persist and post process each object loaded.
     *
     * {@inheritdoc}
     */
    public function load(
        array $fixturesFiles,
        array $parameters = [],
        array $objects = [],
        ?PurgeMode $purgeMode = null
    ): array {
        // We get the objects from the decorated loader
        $objects = $this->decoratedLoader->load(fixturesFiles: $fixturesFiles, parameters: $parameters, objects: $objects, purgeMode: $purgeMode);

        return array_reverse(array: $objects, preserve_keys: true);
    }
}
