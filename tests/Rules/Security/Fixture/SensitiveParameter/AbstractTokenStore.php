<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

abstract class AbstractTokenStore
{
    public function __construct(#[\SensitiveParameter] string $connectionSecret) {}

    public function revoke(#[\SensitiveParameter] string $token, string $reason): void {}

    public function rotate(#[\SensitiveParameter] string $token): void {}

    private function check(#[\SensitiveParameter] string $token): void {}
}
