<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

function hashPassword(string $password): string
{
    return $password;
}

function hashMarkedPassword(#[\SensitiveParameter] string $password): string
{
    return $password;
}
