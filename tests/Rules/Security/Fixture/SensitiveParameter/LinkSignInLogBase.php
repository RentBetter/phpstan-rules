<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

abstract class LinkSignInLogBase
{
    public function __construct(public readonly string $entry) {}
}
