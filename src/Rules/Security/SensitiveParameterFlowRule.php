<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Rules\Security;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PTGS\PHPStanRules\Rules\LevelAwareRule;

/**
 * A parameter marked #[\SensitiveParameter] must not be handed straight on to one that isn't.
 *
 * Marking keeps a value out of the trace frame of the function that receives it. Passed on to a
 * parameter that isn't marked, the same value is written into the next frame down.
 *
 * Only the direct case: the marked parameter passed as a bare variable argument, by position or
 * by name, to a function, method, static method or constructor whose declaration is in our own
 * code, read by reflection: not built into PHP, and not under a `vendor/` directory, whose
 * signatures we cannot change. A call through an interface is checked against the interface's
 * declaration. A value derived from the parameter (`trim($token)`, `$token . $salt`), or stored
 * and read back, is not followed, and neither is a closure's own parameter, whose attributes
 * PHPStan does not reflect; a variable a closure captures from a function that marks it is.
 *
 * @implements Rule<CallLike>
 */
final class SensitiveParameterFlowRule implements Rule
{
    use LevelAwareRule;

    private const int MIN_LEVEL = 5;

    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
        private readonly ?int $ruleLevel = null,
    ) {}

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->belowMinLevel() || $node->isFirstClassCallable()) {
            return [];
        }

        $args = array_values($node->getArgs());
        $sensitiveArgs = [];
        foreach ($args as $index => $arg) {
            if (!$arg->unpack && $arg->value instanceof Variable && \is_string($arg->value->name) && self::isMarkedParameter($arg->value->name, $scope)) {
                $sensitiveArgs[$index] = $arg->value->name;
            }
        }

        if ([] === $sensitiveArgs) {
            return [];
        }

        $errors = [];
        foreach ($this->resolveCallees($node, $scope) as [$description, $parameters]) {
            foreach ($sensitiveArgs as $index => $variableName) {
                $receiving = self::receivingParameter($args, $index, $parameters);
                if (null === $receiving || SensitiveParameterMarker::isReflectionMarked($receiving)) {
                    continue;
                }

                $errors[] = self::error($variableName, $receiving->getName(), $description, $args[$index]);
            }
        }

        return $errors;
    }

    /**
     * Whether the variable is a parameter of the function the call is in, and marked. A closure's
     * own parameters come first; a variable a closure captures is the enclosing function's.
     */
    private static function isMarkedParameter(string $name, Scope $scope): bool
    {
        if ($scope->isInAnonymousFunction()) {
            foreach ($scope->getAnonymousFunctionReflection()->getParameters() as $parameter) {
                if ($parameter->getName() === $name) {
                    return SensitiveParameterMarker::isReflectionMarked($parameter);
                }
            }
        }

        foreach ($scope->getFunction()?->getParameters() ?? [] as $parameter) {
            if ($parameter->getName() === $name) {
                return SensitiveParameterMarker::isReflectionMarked($parameter);
            }
        }

        return false;
    }

    /**
     * The parameter an argument lands in: by name, or by position until an unpacked argument
     * makes positions unknowable; past the last parameter, a variadic one collects it.
     *
     * @param list<Arg>                 $args
     * @param list<ParameterReflection> $parameters
     */
    private static function receivingParameter(array $args, int $index, array $parameters): ?ParameterReflection
    {
        $arg = $args[$index];
        if (null !== $arg->name) {
            foreach ($parameters as $parameter) {
                if ($parameter->getName() === $arg->name->toString()) {
                    return $parameter;
                }
            }

            return null;
        }

        for ($i = 0; $i < $index; $i++) {
            if ($args[$i]->unpack) {
                return null;
            }
        }

        $last = $parameters[\count($parameters) - 1] ?? null;

        return $parameters[$index] ?? (null !== $last && $last->isVariadic() ? $last : null);
    }

    /**
     * The declarations a call reaches that are ours, each described for the message with its
     * parameters. A method call on a union type can reach more than one.
     *
     * @return list<array{string, list<ParameterReflection>}>
     */
    private function resolveCallees(CallLike $node, Scope $scope): array
    {
        // PHPStan also hands a nullsafe call (`$a?->b()`) to rules as a MethodCall
        if ($node instanceof MethodCall) {
            if (!$node->name instanceof Identifier) {
                return [];
            }

            return $this->methods($scope->getType($node->var)->getObjectClassReflections(), $node->name->toString(), $scope);
        }

        if ($node instanceof StaticCall) {
            if (!$node->name instanceof Identifier || !$node->class instanceof Name) {
                return [];
            }

            return $this->methods($this->classes($node->class, $scope), $node->name->toString(), $scope);
        }

        if ($node instanceof New_) {
            if (!$node->class instanceof Name) {
                return [];
            }

            return $this->methods($this->classes($node->class, $scope), '__construct', $scope);
        }

        if ($node instanceof FuncCall && $node->name instanceof Name && $this->reflectionProvider->hasFunction($node->name, $scope)) {
            $function = $this->reflectionProvider->getFunction($node->name, $scope);
            if ($function->isBuiltin() || !self::isOwnFile($function->getFileName())) {
                return [];
            }

            return [[\sprintf('function %s()', $function->getName()), $function->getOnlyVariant()->getParameters()]];
        }

        return [];
    }

    /**
     * @param list<ClassReflection> $classes
     *
     * @return list<array{string, list<ParameterReflection>}>
     */
    private function methods(array $classes, string $name, Scope $scope): array
    {
        $callees = [];
        foreach ($classes as $class) {
            if (!$class->hasMethod($name)) {
                continue;
            }

            $declaringClass = $class->getMethod($name, $scope)->getDeclaringClass();
            if (!self::isOwnClass($declaringClass) || !$declaringClass->hasNativeMethod($name)) {
                continue;
            }

            $method = $declaringClass->getNativeMethod($name);
            $description = \sprintf('%s::%s()', $declaringClass->getDisplayName(), $method->getName());
            $callees[$description] = [$description, $method->getOnlyVariant()->getParameters()];
        }

        return array_values($callees);
    }

    /**
     * @return list<ClassReflection>
     */
    private function classes(Name $name, Scope $scope): array
    {
        $className = $scope->resolveName($name);

        return $this->reflectionProvider->hasClass($className) ? [$this->reflectionProvider->getClass($className)] : [];
    }

    private static function isOwnClass(ClassReflection $class): bool
    {
        return !$class->isBuiltin() && self::isOwnFile($class->getFileName());
    }

    private static function isOwnFile(?string $fileName): bool
    {
        return null !== $fileName && !str_contains(str_replace('\\', '/', $fileName), '/vendor/');
    }

    private static function error(string $variableName, string $parameterName, string $callee, Arg $arg): IdentifierRuleError
    {
        return RuleErrorBuilder::message(\sprintf(
            'Parameter $%s is marked #[\SensitiveParameter] but is passed to $%s of %s, which is not, so its value is written into stack traces there.',
            $variableName,
            $parameterName,
            $callee,
        ))
            ->identifier('ptgs.sensitiveParameter')
            ->line($arg->getStartLine())
            ->tip('Mark the receiving parameter #[\SensitiveParameter] too.')
            ->build();
    }
}
