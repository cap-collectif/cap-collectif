<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests\PhpStyle;

use Capco\QA\PhpStyle\PreferForeachRule;
use PHPStan\Testing\RuleTestCase;

require_once __DIR__ . '/../../../scripts/qa/php-style/PreferForeachRule.php';

require_once __DIR__ . '/fixtures/calls.php.inc';

/**
 * @extends RuleTestCase<PreferForeachRule>
 *
 * @internal
 */
final class PreferForeachRuleTest extends RuleTestCase
{
    public function testReportsNativeArrayMapButKeepsFilteringAndLocalFunctions(): void
    {
        $message = 'Use foreach for transformations instead of array_map().';
        $tip = 'Preserve the original array keys when mapping a single array.';
        $this->analyse(files: [__DIR__ . '/fixtures/calls.php.inc'], expectedErrors: [
            [$message, 36, $tip],
            [$message, 37, $tip],
        ]);
    }

    protected function getRule(): PreferForeachRule
    {
        return new PreferForeachRule(reflectionProvider: self::createReflectionProvider());
    }
}
