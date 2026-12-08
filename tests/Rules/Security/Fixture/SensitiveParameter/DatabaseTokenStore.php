<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

/**
 * Implements TokenStore: find()'s parameter is marked there, so it must be here too.
 */
final class DatabaseTokenStore extends AbstractTokenStore implements TokenStore
{
    public function store(string $value): void {}

    public function find(string $value): ?AccessToken
    {
        return null;
    }

    public function revoke(string $value, string $reason): void {}

    public function rotate(#[\SensitiveParameter] string $value): void {}

    private function check(string $value): void {}
}
