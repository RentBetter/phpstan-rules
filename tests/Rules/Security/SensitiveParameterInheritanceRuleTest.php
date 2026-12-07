<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PTGS\PHPStanRules\Rules\Security\SensitiveParameterInheritanceRule;

/**
 * @extends RuleTestCase<SensitiveParameterInheritanceRule>
 */
final class SensitiveParameterInheritanceRuleTest extends RuleTestCase
{
    private const string FIXTURES = __DIR__ . '/Fixture/SensitiveParameter/';

    private const string NS = 'PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\\';

    private const string TIP = 'Mark it #[\SensitiveParameter] too.';

    public static function getAdditionalConfigFiles(): array
    {
        return SensitiveParameterNameRuleTest::getAdditionalConfigFiles();
    }

    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(SensitiveParameterInheritanceRule::class);
    }

    public function testImplementationDropsTheMarking(): void
    {
        $this->analyse([self::FIXTURES . 'DatabaseTokenStore.php'], [
            [self::message('value', 'DatabaseTokenStore::find()', 'plainToken', 'TokenStore::find()'), 14, self::TIP],
            [self::message('value', 'DatabaseTokenStore::revoke()', 'token', 'AbstractTokenStore::revoke()'), 19, self::TIP],
        ]);
    }

    private static function message(string $parameter, string $method, string $prototypeParameter, string $prototype): string
    {
        return \sprintf(
            'Parameter $%s of method %s is not marked #[\SensitiveParameter], though $%s of %s, which it implements, is: PHP does not inherit the attribute.',
            $parameter,
            self::NS . $method,
            $prototypeParameter,
            self::NS . $prototype,
        );
    }
}
