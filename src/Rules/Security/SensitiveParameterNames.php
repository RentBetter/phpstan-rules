<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Rules\Security;

/**
 * Which parameter names say the value is a secret.
 *
 * A name matches an entry when the name ends with it on a word boundary, comparing camelCase or
 * snake_case words without case: `token` matches `$token`, `$refreshToken` and `$tokens`, but not
 * `$tokenType`, `$tokenHash` or `$csrfTokenId`, whose last word says they hold something about a
 * secret rather than the secret. An entry may be several words (`apiKey`), and a trailing `s` on
 * the name is allowed, so a list of secrets matches too. A name that matches a `notSecret` entry
 * never matches, whatever else it ends with.
 */
final class SensitiveParameterNames
{
    /** @var list<string> */
    private readonly array $secret;

    /** @var list<string> */
    private readonly array $notSecret;

    /**
     * @param list<string> $secret    names that hold a secret
     * @param list<string> $notSecret names that end like a secret and hold none
     */
    public function __construct(array $secret, array $notSecret = [])
    {
        $this->secret = array_map(self::normalize(...), $secret);
        $this->notSecret = array_map(self::normalize(...), $notSecret);
    }

    public function isSecret(string $name): bool
    {
        $endings = self::endings($name);

        return self::matchesAny($endings, $this->secret) && !self::matchesAny($endings, $this->notSecret);
    }

    /**
     * The name's word-aligned endings, lower-cased and joined: `refreshToken` gives `refreshtoken`
     * and `token`.
     *
     * @return list<string>
     */
    private static function endings(string $name): array
    {
        $words = preg_split('/_+|(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', $name, -1, \PREG_SPLIT_NO_EMPTY);
        if (false === $words || [] === $words) {
            return [];
        }

        $endings = [];
        $count = \count($words);
        for ($i = 0; $i < $count; $i++) {
            $endings[] = strtolower(implode('', \array_slice($words, $i)));
        }

        return $endings;
    }

    /**
     * @param list<string> $endings
     * @param list<string> $entries
     */
    private static function matchesAny(array $endings, array $entries): bool
    {
        foreach ($endings as $ending) {
            foreach ($entries as $entry) {
                if ($ending === $entry || $ending === $entry . 's') {
                    return true;
                }
            }
        }

        return false;
    }

    private static function normalize(string $entry): string
    {
        return strtolower(str_replace('_', '', $entry));
    }
}
