<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

use SensitiveParameter as Secret;

final class AliasedMarker
{
    public function signIn(#[Secret] string $password, #[Secret] string &$token): void {}

    public function relay(#[Secret] string $token): void
    {
        $this->signIn('', $token);
        $this->unmarkedByReference($token);
    }

    private function unmarkedByReference(string &$value): void {}
}
