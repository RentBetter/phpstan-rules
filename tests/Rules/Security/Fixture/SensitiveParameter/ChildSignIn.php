<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

final class ChildSignIn extends LinkSignIn
{
    public function __construct(TokenStore $store, #[\SensitiveParameter] string $token)
    {
        parent::__construct($store);
        parent::verify('', $token);
    }
}
