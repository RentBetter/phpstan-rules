<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

final class AccessToken
{
    public function __construct(#[\SensitiveParameter] public readonly string $value) {}
}
