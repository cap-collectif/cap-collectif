<?php

declare(strict_types=1);

use Capco\QA\PhpStyle\PreferForeachRule;
use Capco\QA\PhpStyle\RequireNamedArgumentsRule;

require_once __DIR__ . '/PreferForeachRule.php';

require_once __DIR__ . '/RequireNamedArgumentsRule.php';

return [
    'rules' => [
        RequireNamedArgumentsRule::class,
        PreferForeachRule::class,
    ],
];
