<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Rules\Security;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PTGS\PHPStanRules\Rules\LevelAwareRule;

/**
 * A parameter whose name says it holds a secret must be marked #[\SensitiveParameter].
 *
 * PHP writes a call's arguments into every stack trace, and traces travel: to error trackers, to
 * logs, into databases. A marked parameter is replaced there by a SensitiveParameterValue.
 *
 * Applies to every function, method, closure and arrow function in the analysed code, abstract
 * and interface methods included: a call through an interface is checked against the interface's
 * declaration (see SensitiveParameterFlowRule), so the contract has to say it too. The names come
 * from `ptgs.sensitiveParameterNames` (see SensitiveParameterNames).
 *
 * Skips a parameter whose type cannot hold a secret's text: one typed only as objects (an entity,
 * a Cookie, a TokenInterface: a trace shows an object as its class name), as int, float or bool,
 * or as an array of those. An untyped or mixed parameter is checked.
 *
 * @implements Rule<FunctionLike>
 */
final class SensitiveParameterNameRule implements Rule
{
    use LevelAwareRule;

    private const int MIN_LEVEL = 5;

    public function __construct(
        private readonly SensitiveParameterNames $names,
        private readonly ReflectionProvider $reflectionProvider,
        private readonly ?int $ruleLevel = null,
    ) {}

    public function getNodeType(): string
    {
        return FunctionLike::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->belowMinLevel()) {
            return [];
        }

        $errors = [];
        $reflected = null;

        foreach ($node->getParams() as $param) {
            if (!$param->var instanceof Variable || !\is_string($param->var->name)) {
                continue;
            }

            $name = $param->var->name;
            if (!$this->names->isSecret($name) || SensitiveParameterMarker::isMarked($param)) {
                continue;
            }

            $reflected ??= $this->reflectedParameters($node, $scope);
            $type = $reflected[$name] ?? $scope->getFunctionType($param->type, false, $param->variadic);
            if (!self::canHoldSecret($type)) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Parameter $%s of %s is named for a secret but is not marked #[\SensitiveParameter], so its value is written into stack traces.',
                $name,
                $this->describe($node, $scope),
            ))
                ->identifier('ptgs.sensitiveParameter')
                ->line($param->getStartLine())
                ->tip('Mark it #[\SensitiveParameter]. If the name holds no secret, add it to ptgs.sensitiveParameterNames.notSecret, or ignore the line saying why.')
                ->build();
        }

        return $errors;
    }

    /**
     * A string could be the secret itself, and an array could hold one. An object could not: a
     * trace shows one as its class name, whatever it holds.
     */
    private static function canHoldSecret(Type $type): bool
    {
        if (!$type->isString()->no()) {
            return true;
        }

        if ($type->isArray()->no()) {
            return false;
        }

        return self::canHoldSecret($type->getIterableValueType());
    }

    /**
     * Each parameter's type as PHPStan resolves it, PHPDoc included, when the function is one it
     * reflects by name. Closures fall back to the declared type.
     *
     * @return array<string, Type>
     */
    private function reflectedParameters(FunctionLike $node, Scope $scope): array
    {
        $parameters = [];
        if ($node instanceof ClassMethod) {
            $class = $scope->isInTrait() ? $scope->getTraitReflection() : $scope->getClassReflection();
            $method = $node->name->toString();
            if (null !== $class && $class->hasNativeMethod($method)) {
                $parameters = $class->getNativeMethod($method)->getOnlyVariant()->getParameters();
            }
        } elseif ($node instanceof Function_ && null !== $node->namespacedName) {
            if ($this->reflectionProvider->hasFunction($node->namespacedName, null)) {
                $parameters = $this->reflectionProvider->getFunction($node->namespacedName, null)->getOnlyVariant()->getParameters();
            }
        }

        return array_combine(
            array_map(static fn(ParameterReflection $parameter): string => $parameter->getName(), $parameters),
            array_map(static fn(ParameterReflection $parameter): Type => $parameter->getType(), $parameters),
        );
    }

    private function describe(FunctionLike $node, Scope $scope): string
    {
        return match (true) {
            $node instanceof ClassMethod => \sprintf('method %s::%s()', ($scope->isInTrait() ? $scope->getTraitReflection() : $scope->getClassReflection())?->getDisplayName() ?? 'class@anonymous', $node->name->toString()),
            $node instanceof Function_ => \sprintf('function %s()', ($node->namespacedName ?? $node->name)->toString()),
            $node instanceof Closure => 'an anonymous function',
            $node instanceof ArrowFunction => 'an arrow function',
            default => 'a property hook',
        };
    }
}
