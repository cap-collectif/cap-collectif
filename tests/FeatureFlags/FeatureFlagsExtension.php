<?php

namespace Capco\Tests\FeatureFlags;

use PHPUnit\Runner\AfterTestHook;
use PHPUnit\Runner\BeforeTestHook;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FeatureFlagsExtension implements BeforeTestHook, AfterTestHook
{
    public function executeBeforeTest(string $test): void
    {
        $class = $this->featureFlagTestClass(test: $test);
        if (null !== $class) {
            self::reset(overrides: is_a(object_or_class: $class, class: FeatureFlagsAwareTest::class, allow_string: true) ? $class::featureFlagOverrides() : []);
        }
    }

    public function executeAfterTest(string $test, float $time): void
    {
        if (null !== $this->featureFlagTestClass(test: $test)) {
            self::reset();
        }
    }

    /** @param array<string, bool> $overrides */
    public static function reset(array $overrides = []): void
    {
        (new FeatureFlagsResetter())->reset(overrides: $overrides);
    }

    /** @return null|class-string<FeatureFlagsAwareTest>|class-string<KernelTestCase> */
    private function featureFlagTestClass(string $test): ?string
    {
        $class = explode(separator: '::', string: $test, limit: 2)[0];

        return is_a(object_or_class: $class, class: KernelTestCase::class, allow_string: true) || is_a(object_or_class: $class, class: FeatureFlagsAwareTest::class, allow_string: true) ? $class : null;
    }
}
