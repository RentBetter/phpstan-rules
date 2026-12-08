<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

interface TokenStore
{
    public function store(string $plainToken): void;

    public function find(#[\SensitiveParameter] string $plainToken): ?AccessToken;
}
