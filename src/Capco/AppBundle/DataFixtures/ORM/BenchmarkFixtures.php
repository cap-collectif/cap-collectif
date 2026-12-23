<?php

declare(strict_types=1);

namespace Capco\AppBundle\DataFixtures\ORM;

final class BenchmarkFixtures extends PlatformFixtures
{
    public static function getGroups(): array
    {
        return ['benchmark'];
    }
}
