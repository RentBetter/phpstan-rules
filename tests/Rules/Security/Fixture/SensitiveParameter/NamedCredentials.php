<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter;

use SensitiveParameter;

final class NamedCredentials
{
    public function __construct(
        private string $apiKey,
        #[SensitiveParameter] private string $clientSecret,
        private string $apiKeyId,
    ) {}

    public function signIn(string $email, string $password, ?string $refreshToken = null): void {}

    public function marked(#[SensitiveParameter] string $password, #[\SensitiveParameter] string $token): void {}

    /**
     * @param list<string> $tokens
     */
    public function revokeAll(array $tokens, string ...$secrets): void {}

    public function untyped($jwt, mixed $authorizationCode): void {}

    public function snake(string $stripe_api_key, string $DATABASE_DSN): void {}

    public function notSecret(string $pageToken, string $nextPageToken, string $nextPageTokenSecret): void {}

    /**
     * Named for a secret's metadata, not the secret.
     */
    public function metadata(
        string $tokenType,
        string $tokenId,
        string $tokenHash,
        string $csrfTokenId,
        string $secretName,
        string $codeMac,
        string $passwordHint,
        string $signatureName,
        string $apikeyring,
    ): void {}

    /**
     * Types that cannot hold a secret's text.
     *
     * @param list<AccessToken> $accessTokens
     * @param iterable<AccessToken> $refreshTokens
     */
    public function objects(AccessToken $token, ?AccessToken $secret, array $accessTokens, iterable $refreshTokens, int $inputTokens, bool $password): void {}

    public function closures(): void
    {
        $a = static function (string $token, #[SensitiveParameter] string $secret): void {};
        $b = static fn(string $password): string => $password;
    }
}
