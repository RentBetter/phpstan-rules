<?php

declare(strict_types=1);

namespace PTGS\PHPStanRules\Tests\Rules\Security;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PTGS\PHPStanRules\Rules\Security\SensitiveParameterFlowRule;

/**
 * @extends RuleTestCase<SensitiveParameterFlowRule>
 */
final class SensitiveParameterFlowRuleTest extends RuleTestCase
{
    private const string FIXTURES = __DIR__ . '/Fixture/SensitiveParameter/';

    private const string NS = 'PTGS\PHPStanRules\Tests\Rules\Security\Fixture\SensitiveParameter\\';

    private const string TIP = 'Mark the receiving parameter #[\SensitiveParameter] too.';

    public static function getAdditionalConfigFiles(): array
    {
        return SensitiveParameterNameRuleTest::getAdditionalConfigFiles();
    }

    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(SensitiveParameterFlowRule::class);
    }

    public function testMarkedParameterPassedToAnUnmarkedOne(): void
    {
        $this->analyse([self::FIXTURES . 'LinkSignIn.php'], [
            [self::message('token', 'value', self::NS . 'LinkSignIn::check()'), 19, self::TIP],
            [self::message('token', 'value', self::NS . 'LinkSignIn::check()'), 21, self::TIP],
            [self::message('token', 'plainToken', self::NS . 'TokenStore::store()'), 23, self::TIP],
            [self::message('token', 'plainToken', self::NS . 'TokenStore::store()'), 25, self::TIP],
            [self::message('token', 'code', self::NS . 'LinkSignIn::verify()'), 26, self::TIP],
            [self::message('code', 'code', self::NS . 'LinkSignIn::verify()'), 27, self::TIP],
            [self::message('token', 'entry', self::NS . 'LinkSignInLogBase::__construct()'), 29, self::TIP],
            [self::message('token', 'password', 'function ' . self::NS . 'hashPassword()'), 30, self::TIP],
            [self::message('token', 'values', self::NS . 'LinkSignIn::collect()'), 32, self::TIP],
            [self::message('code', 'values', self::NS . 'LinkSignIn::collect()'), 32, self::TIP],
            [self::message('code', 'code', self::NS . 'LinkSignIn::verify()'), 35, self::TIP],
            [self::message('token', 'signingKey', self::NS . 'RequestSigner::sign()'), 36, self::TIP],
            [self::message('code', 'value', self::NS . 'LinkSignIn::check()'), 45, self::TIP],
            [self::message('token', 'value', self::NS . 'LinkSignIn::check()'), 50, self::TIP],
        ]);
    }

    public function testParentCalls(): void
    {
        $this->analyse([self::FIXTURES . 'ChildSignIn.php'], [
            [self::message('token', 'code', self::NS . 'LinkSignIn::verify()'), 12, self::TIP],
        ]);
    }

    public function testAliasedMarkersAndByReferenceParameters(): void
    {
        $this->analyse([self::FIXTURES . 'AliasedMarker.php'], [
            [self::message('token', 'value', self::NS . 'AliasedMarker::unmarkedByReference()'), 16, self::TIP],
        ]);
    }

    private static function message(string $variable, string $parameter, string $callee): string
    {
        return \sprintf('Parameter $%s is marked #[\SensitiveParameter] but is passed to $%s of %s, which is not, so its value is written into stack traces there.', $variable, $parameter, $callee);
    }
}
