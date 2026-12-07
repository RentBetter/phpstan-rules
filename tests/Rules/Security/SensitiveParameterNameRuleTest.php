<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PTGS\PHPStanRules\Rules\Security\SensitiveParameterNameRule;

/**
 * @extends RuleTestCase<SensitiveParameterNameRule>
 */
final class SensitiveParameterNameRuleTest extends RuleTestCase
{
    private const string FIXTURES = __DIR__ . '/Fixture/SensitiveParameter/';

    private const string TIP = 'Mark it #[\SensitiveParameter]. If the name holds no secret, add it to ptgs.sensitiveParameterNames.notSecret, or ignore the line saying why.';

    /**
     * The package's own configuration, so the shipped name list and its wiring are what is tested,
     * plus a project's addition to it.
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon', __DIR__ . '/sensitive-parameter.neon'];
    }

    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(SensitiveParameterNameRule::class);
    }

    public function testParametersNamedForASecret(): void
    {
        $this->analyse([self::FIXTURES . 'NamedCredentials.php'], [
            [self::message('apiKey', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::__construct()'), 12, self::TIP],
            [self::message('password', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::signIn()'), 17, self::TIP],
            [self::message('refreshToken', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::signIn()'), 17, self::TIP],
            [self::message('tokens', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::revokeAll()'), 24, self::TIP],
            [self::message('secrets', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::revokeAll()'), 24, self::TIP],
            [self::message('jwt', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::untyped()'), 26, self::TIP],
            [self::message('authorizationCode', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::untyped()'), 26, self::TIP],
            [self::message('stripe_api_key', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::snake()'), 28, self::TIP],
            [self::message('DATABASE_DSN', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::snake()'), 28, self::TIP],
            [self::message('nextPageTokenSecret', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\NamedCredentials::notSecret()'), 30, self::TIP],
            [self::message('token', 'an anonymous function'), 57, self::TIP],
            [self::message('password', 'an arrow function'), 58, self::TIP],
        ]);
    }

    public function testInterfacesTraitsAndFunctions(): void
    {
        $this->analyse([self::FIXTURES . 'TokenStore.php', self::FIXTURES . 'SignsRequests.php', self::FIXTURES . 'RequestSigner.php', self::FIXTURES . 'functions.php'], [
            [self::message('plainToken', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\TokenStore::store()'), 9, self::TIP],
            [self::message('signingKey', 'method PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\SignsRequests::sign()'), 9, self::TIP],
            [self::message('password', 'function PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\hashPassword()'), 7, self::TIP],
        ]);
    }

    public function testAnAliasedImportMarksToo(): void
    {
        $this->analyse([self::FIXTURES . 'AliasedMarker.php'], []);
    }

    private static function message(string $parameter, string $function): string
    {
        return \sprintf('Parameter $%s of %s is named for a secret but is not marked #[\SensitiveParameter], so its value is written into stack traces.', $parameter, $function);
    }
}
