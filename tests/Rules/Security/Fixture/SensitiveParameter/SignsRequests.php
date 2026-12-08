<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

trait SignsRequests
{
    public function sign(string $payload, string $signingKey): string
    {
        return $payload . $signingKey;
    }
}
