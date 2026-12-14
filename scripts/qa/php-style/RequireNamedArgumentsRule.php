<?php

declare(strict_types=1);

namespace Capco\QA\PhpStyle;

use Doctrine\Common\Collections\Collection;
use Doctrine\Persistence\ObjectManager;
use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ParametersAcceptor;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/** @implements Rule<CallLike> */
final class RequireNamedArgumentsRule implements Rule
{
    public function __construct(private readonly ReflectionProvider $reflectionProvider) {}

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->isFirstClassCallable()) {
            return [];
        }

        $arguments = $node->getArgs();

        if ([] === $arguments || null !== $arguments[0]->name) {
            return [];
        }

        if ($node instanceof MethodCall && $node->name instanceof Identifier) {
            $methodName = $node->name->toString();
            $receiverType = $scope->getType(node: $node->var);

            // Doctrine implementations use different parameter names from their interfaces.
            if (
                (\in_array(needle: $methodName, haystack: ['persist', 'remove', 'detach', 'refresh', 'contains', 'getRepository'], strict: true)
                    && (new ObjectType(className: ObjectManager::class))->isSuperTypeOf(type: $receiverType)->yes())
                || ('add' === $methodName
                    && (new ObjectType(className: Collection::class))->isSuperTypeOf(type: $receiverType)->yes())
            ) {
                return [];
            }
        }

        $variants = $this->getNamedVariants(call: $node, scope: $scope);
        $parameters = [];

        foreach ($arguments as $position => $argument) {
            if ($argument->unpack) {
                return [];
            }

            if (null !== $argument->name) {
                break;
            }

            $name = $this->getParameterName(variants: $variants, position: $position);

            if (null === $name) {
                return [];
            }

            $parameters[] = '$' . $name;
        }

        return [
            RuleErrorBuilder::message(message: 'Use named arguments for positional parameters.')
                ->tip(tip: 'Name these arguments: ' . implode(separator: ', ', array: $parameters) . '.')
                ->identifier(identifier: 'capcoStyle.namedArguments')
                ->build(),
        ];
    }

    /** @return ParametersAcceptor[] */
    private function getNamedVariants(CallLike $call, Scope $scope): array
    {
        if ($call instanceof FuncCall) {
            if ($call->name instanceof Name) {
                if (!$this->reflectionProvider->hasFunction(nameNode: $call->name, namespaceAnswerer: $scope)) {
                    return [];
                }

                $function = $this->reflectionProvider->getFunction(nameNode: $call->name, namespaceAnswerer: $scope);

                return $function->acceptsNamedArguments() ? ($function->getNamedArgumentsVariants() ?? $function->getVariants()) : [];
            }

            $type = $scope->getType(node: $call->name);

            if (!$type->isCallable()->yes()) {
                return [];
            }

            $variants = $type->getCallableParametersAcceptors(scope: $scope);

            foreach ($variants as $variant) {
                if (!$variant->acceptsNamedArguments()) {
                    return [];
                }
            }

            return $variants;
        }

        if ($call instanceof New_) {
            $type = $call->class instanceof Name
                ? $scope->resolveTypeByName(name: $call->class)
                : $scope->getType(node: $call)->getObjectTypeOrClassStringObjectType();
            $method = $scope->getMethodReflection(typeWithMethod: $type, methodName: '__construct');
        } elseif ($call instanceof StaticCall && $call->name instanceof Identifier) {
            $type = $call->class instanceof Name
                ? $scope->resolveTypeByName(name: $call->class)
                : $scope->getType(node: $call->class)->getObjectTypeOrClassStringObjectType();
            $method = $scope->getMethodReflection(typeWithMethod: $type, methodName: $call->name->toString());
        } elseif ($call instanceof MethodCall && $call->name instanceof Identifier) {
            // PHPStan also visits nullsafe calls as method calls.
            $method = $scope->getMethodReflection(
                typeWithMethod: $scope->getType(node: $call->var),
                methodName: $call->name->toString(),
            );
        } else {
            return [];
        }

        return null !== $method && $method->acceptsNamedArguments() ? ($method->getNamedArgumentsVariants() ?? $method->getVariants()) : [];
    }

    /** @param ParametersAcceptor[] $variants */
    private function getParameterName(array $variants, int $position): ?string
    {
        $name = null;

        foreach ($variants as $variant) {
            $parameter = $variant->getParameters()[$position] ?? null;

            if (null === $parameter || $parameter->isVariadic()) {
                return null;
            }

            if (null !== $name && $name !== $parameter->getName()) {
                return null;
            }

            $name = $parameter->getName();
        }

        return $name;
    }
}
