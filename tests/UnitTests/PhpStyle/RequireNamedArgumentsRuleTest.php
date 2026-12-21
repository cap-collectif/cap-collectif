<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests\PhpStyle;

use Capco\QA\PhpStyle\RequireNamedArgumentsRule;
use PHPStan\Testing\RuleTestCase;

require_once __DIR__ . '/../../../scripts/qa/php-style/RequireNamedArgumentsRule.php';

require_once __DIR__ . '/fixtures/calls.php.inc';

/**
 * @extends RuleTestCase<RequireNamedArgumentsRule>
 *
 * @internal
 */
final class RequireNamedArgumentsRuleTest extends RuleTestCase
{
    public function testReportsOnlyPositionalCallsThatCanUseNamedArguments(): void
    {
        $message = 'Use named arguments for positional parameters.';
        $this->analyse(files: [__DIR__ . '/fixtures/calls.php.inc'], expectedErrors: [
            [$message, 21, 'Name these arguments: $filename.'],
            [$message, 22, 'Name these arguments: $project, $includeDrafts.'],
            [$message, 23, 'Name these arguments: $project.'],
            [$message, 24, 'Name these arguments: $name.'],
            [$message, 25, 'Name these arguments: $project.'],
            [$message, 26, 'Name these arguments: $string.'],
            [$message, 28, 'Name these arguments: $value.'],
            [$message, 60, 'Name these arguments: $className, $id.'],
            [$message, 80, 'Name these arguments: $className, $id.'],
            [$message, 94, 'Name these arguments: $message.'],
        ]);
    }

    protected function getRule(): RequireNamedArgumentsRule
    {
        return new RequireNamedArgumentsRule(reflectionProvider: self::createReflectionProvider());
    }
}
