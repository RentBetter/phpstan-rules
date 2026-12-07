<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

use PhpParser\Node\Scalar\String_;
use SensitiveParameter;

class LinkSignIn
{
    public function __construct(
        private readonly TokenStore $store,
        private readonly ?TokenStore $fallback = null,
    ) {}

    public function redeem(#[SensitiveParameter] string $token, #[SensitiveParameter] string $code, string $email): void
    {
        $this->check($token);
        $this->checkMarked($token);
        $this->check(value: $token);
        $this->check(trim($token));
        $this->store->store($token);
        $this->store->find($token);
        $this->fallback?->store($token);
        self::verify($email, $token);
        static::verify(code: $code, email: $email);
        new AccessToken($token);
        new LinkSignInLog($token);
        hashPassword($token);
        hashMarkedPassword($token);
        $this->collect('first', $token, $code);
        $this->check($email);
        $this->check(...[$token]);
        $this->verify(...[$email], code: $code);
        (new RequestSigner())->sign($email, $token);

        // Not ours: built into PHP, or a vendor class
        hash('sha256', $token);
        new String_($token);
        new \ArrayObject([$token]);

        $closure = function (string $token) use ($code): void {
            $this->check($token);
            $this->check($code);
        };
        $marked = function (#[SensitiveParameter] string $secret): void {
            $this->check($secret);
        };
        $arrow = fn(): string => $this->check($token);
    }

    private function check(string $value): string
    {
        return $value;
    }

    private function checkMarked(#[SensitiveParameter] string $value): void {}

    public static function verify(string $email, string $code): void {}

    private function collect(string $label, string ...$values): void {}
}
