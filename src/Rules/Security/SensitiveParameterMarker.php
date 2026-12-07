<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Rules\Security;

use PhpParser\Node\Param;
use PHPStan\Reflection\ExtendedParameterReflection;
use PHPStan\Reflection\ParameterReflection;

/**
 * Whether a parameter carries #[\SensitiveParameter], read from the syntax tree or from reflection.
 */
final class SensitiveParameterMarker
{
    private const string ATTRIBUTE = 'SensitiveParameter';

    public static function isMarked(Param $param): bool
    {
        foreach ($param->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (0 === strcasecmp(ltrim($attribute->name->toString(), '\\'), self::ATTRIBUTE)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * A parameter whose reflection cannot list its attributes (a closure's, as PHPStan reflects
     * it) reads as unmarked.
     */
    public static function isReflectionMarked(ParameterReflection $parameter): bool
    {
        if (!$parameter instanceof ExtendedParameterReflection) {
            return false;
        }

        foreach ($parameter->getAttributes() as $attribute) {
            if (0 === strcasecmp(ltrim($attribute->getName(), '\\'), self::ATTRIBUTE)) {
                return true;
            }
        }

        return false;
    }
}
