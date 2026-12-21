<?php

declare(strict_types=1);

namespace Capco\QA\PhpStyle;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\PersistentCollection;
use Doctrine\Persistence\ObjectManager;
use GuzzleHttp\Psr7\Response;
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
use Psr\Container\ContainerInterface;
use Psr\Http\Message\MessageInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBag;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\RoutableMessageBus;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** @implements Rule<CallLike> */
final class RequireNamedArgumentsRule implements Rule
{
    // These implementations can use different parameter names from their interfaces.
    private const INTERFACE_IMPLEMENTATIONS = [
        AuthorizationCheckerInterface::class => Security::class,
        Collection::class => PersistentCollection::class,
        ContainerInterface::class => ContainerBag::class,
        EntityManagerInterface::class => EntityManager::class,
        MessageBusInterface::class => RoutableMessageBus::class,
        MessageInterface::class => Response::class,
        ObjectManager::class => EntityManager::class,
    ];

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

                return $function->acceptsNamedArguments()->yes() ? ($function->getNamedArgumentsVariants() ?? $function->getVariants()) : [];
            }

            $type = $scope->getType(node: $call->name);

            if (!$type->isCallable()->yes()) {
                return [];
            }

            $variants = $type->getCallableParametersAcceptors(scope: $scope);

            foreach ($variants as $variant) {
                if (!$variant->acceptsNamedArguments()->yes()) {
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

        if (null === $method || !$method->acceptsNamedArguments()->yes() || !$method->getDeclaringClass()->hasNativeMethod(methodName: $method->getName())) {
            return [];
        }

        $variants = $method->getNamedArgumentsVariants() ?? $method->getVariants();
        $declaringClass = $method->getDeclaringClass()->getName();

        // PHPStan resolves IntlDateFormatter through the symfony/intl stub, where
        // the constructor parameters are named $datetype and $timetype.
        // Native PHP ext-intl uses $dateType and $timeType instead.
        // Since named arguments are case-sensitive, following PHPStan's suggestion
        // would cause an "Unknown named parameter" error at runtime.
        // Allow positional arguments until both signatures agree.
        if ($call instanceof New_
            && \in_array(needle: \IntlDateFormatter::class, haystack: $scope->getType(node: $call)->getObjectClassNames(), strict: true)
            && 'datetype' === $this->getParameterName(variants: $variants, position: 1)) {
            return [];
        }

        // Symfony names the second argument $params on the interface and $parameters on the implementation.
        if (ExecutionContextInterface::class === $declaringClass && 'addViolation' === $method->getName() && \count(value: $call->getArgs()) > 1) {
            return [];
        }

        $implementationClass = self::INTERFACE_IMPLEMENTATIONS[$declaringClass] ?? null;
        if (null !== $implementationClass) {
            $implementation = $this->reflectionProvider->getClass(className: $implementationClass);
            if ($implementation->hasNativeMethod(methodName: $method->getName())) {
                $implementationMethod = $implementation->getNativeMethod(methodName: $method->getName());

                return [...$variants, ...($implementationMethod->getNamedArgumentsVariants() ?? $implementationMethod->getVariants())];
            }
        }

        return $variants;
    }

    /** @param ParametersAcceptor[] $variants */
    private function getParameterName(array $variants, int $position): ?string
    {
        $name = null;

        foreach ($variants as $variant) {
            $parameter = $variant->getParameters()[$position] ?? null;

            if (null === $parameter || $parameter->isVariadic() || '' === $parameter->getName()) {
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
