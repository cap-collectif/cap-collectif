<?php

declare(strict_types=1);

namespace Capco\QA\PhpStyle;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<FuncCall> */
final class PreferForeachRule implements Rule
{
    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Name || $node->isFirstClassCallable()) {
            return [];
        }

        $function = $this->reflectionProvider->resolveFunctionName(nameNode: $node->name, namespaceAnswerer: $scope);

        if (null === $function || 'array_map' !== strtolower(string: $function)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(message: 'Use foreach for transformations instead of array_map().')
                ->tip(tip: 'Preserve the original array keys when mapping a single array.')
                ->identifier(identifier: 'capcoStyle.preferForeach')
                ->build(),
        ];
    }
}
