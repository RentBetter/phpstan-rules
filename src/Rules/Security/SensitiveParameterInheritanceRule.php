<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Rules\Security;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PTGS\PHPStanRules\Rules\LevelAwareRule;

/**
 * A method that implements or overrides one whose parameter is marked #[\SensitiveParameter] must
 * mark that parameter too.
 *
 * PHP does not inherit the attribute: a trace shows the frame of the method that ran, so an
 * implementation that drops the marking writes the value there, whatever its interface says. The
 * interface or parent may be vendor code (Symfony marks its password and secret parameters); the
 * implementation is ours to change. Parameters are matched by position, as PHP matches them.
 * Constructors and private methods implement nothing and are skipped.
 *
 * @implements Rule<InClassMethodNode>
 */
final class SensitiveParameterInheritanceRule implements Rule
{
    use LevelAwareRule;

    private const int MIN_LEVEL = 5;

    public function __construct(
        private readonly ?int $ruleLevel = null,
    ) {}

    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $method = $node->getMethodReflection();
        $name = $method->getName();
        if ($this->belowMinLevel() || $method->isPrivate() || '__construct' === strtolower($name)) {
            return [];
        }

        $prototypes = $this->prototypes($node, $name);
        if ([] === $prototypes) {
            return [];
        }

        $errors = [];
        $params = $node->getOriginalNode()->getParams();
        foreach ($method->getOnlyVariant()->getParameters() as $index => $parameter) {
            if (SensitiveParameterMarker::isReflectionMarked($parameter)) {
                continue;
            }

            foreach ($prototypes as $prototype) {
                $prototypeParameter = $prototype->getOnlyVariant()->getParameters()[$index] ?? null;
                if (null === $prototypeParameter || !SensitiveParameterMarker::isReflectionMarked($prototypeParameter)) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(\sprintf(
                    'Parameter $%s of method %s::%s() is not marked #[\SensitiveParameter], though $%s of %s::%s(), which it implements, is: PHP does not inherit the attribute.',
                    $parameter->getName(),
                    $node->getClassReflection()->getDisplayName(),
                    $name,
                    $prototypeParameter->getName(),
                    $prototype->getDeclaringClass()->getDisplayName(),
                    $prototype->getName(),
                ))
                    ->identifier('ptgs.sensitiveParameter')
                    ->line(($params[$index] ?? $node->getOriginalNode())->getStartLine())
                    ->tip('Mark it #[\SensitiveParameter] too.')
                    ->build();

                break;
            }
        }

        return $errors;
    }

    /**
     * The parent class's method of that name, and each interface's.
     *
     * @return list<ExtendedMethodReflection>
     */
    private function prototypes(InClassMethodNode $node, string $name): array
    {
        $class = $node->getClassReflection();
        $prototypes = [];

        $parent = $class->getParentClass();
        if (null !== $parent && $parent->hasNativeMethod($name) && !$parent->getNativeMethod($name)->isPrivate()) {
            $prototypes[] = $parent->getNativeMethod($name);
        }

        foreach ($class->getInterfaces() as $interface) {
            if ($interface->hasNativeMethod($name)) {
                $prototypes[] = $interface->getNativeMethod($name);
            }
        }

        return $prototypes;
    }
}
