<?php

/**
 * CampaignNameCheck - Matomo plugin
 *
 * @link https://nam-tran.de
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CampaignNameCheck\tests\Unit;

use PHPUnit\Framework\TestCase;
use Piwik\Plugins\CampaignNameCheck\Checker\CampaignValueChecker as C;
use Piwik\Plugins\CampaignNameCheck\Checker\Rules;

/**
 * @group CampaignNameCheck
 * @group CampaignValueCheckerTest
 * @group Plugins
 */
class CampaignValueCheckerTest extends TestCase
{
    private function checker(?callable $configure = null)
    {
        $rules = new Rules();
        $rules->allowedMediums = Rules::parseList("cpc\nemail\nsocial");
        if ($configure) {
            $configure($rules);
        }
        return new C($rules);
    }

    public function testValidValueHasNoIssues()
    {
        $this->assertSame([], $this->checker()->checkValue(C::FIELD_NAME, '2026-12_newsletter_xmas'));
        $this->assertSame([], $this->checker()->checkValue(C::FIELD_MEDIUM, 'email'));
    }

    public function testUppercaseWhitespaceAndUmlauts()
    {
        $issues = $this->checker()->checkValue(C::FIELD_NAME, 'Frühlings Aktion');
        $this->assertArrayHasKey(C::ISSUE_UPPERCASE, $issues);
        $this->assertArrayHasKey(C::ISSUE_WHITESPACE, $issues);
        $this->assertArrayHasKey(C::ISSUE_NON_ASCII, $issues);
        $this->assertArrayNotHasKey(C::ISSUE_INVALID_CHARS, $issues);
    }

    public function testChecksCanBeSwitchedOff()
    {
        $checker = $this->checker(function (Rules $rules) {
            $rules->requireLowercase = false;
            $rules->forbidWhitespace = false;
            $rules->asciiOnly = false;
        });
        $this->assertSame([], $checker->checkValue(C::FIELD_NAME, 'Frühlings Aktion'));
    }

    public function testInvalidCharactersAreListedOnce()
    {
        $issues = $this->checker()->checkValue(C::FIELD_NAME, 'sale!!/2026?');
        $this->assertSame('!/?', $issues[C::ISSUE_INVALID_CHARS]);
    }

    public function testSeparatorsAreConfigurable()
    {
        $checker = $this->checker(function (Rules $rules) {
            $rules->allowedSeparators = '_';
        });
        $issues = $checker->checkValue(C::FIELD_NAME, 'spring-sale');
        $this->assertSame('-', $issues[C::ISSUE_INVALID_CHARS]);
    }

    public function testEmptyPartsAndMinimumParts()
    {
        $checker = $this->checker(function (Rules $rules) {
            $rules->minNameParts = 3;
        });
        $issues = $checker->checkValue(C::FIELD_NAME, 'newsletter__xmas');
        $this->assertArrayHasKey(C::ISSUE_EMPTY_PART, $issues);
        $this->assertSame('3', $issues[C::ISSUE_TOO_FEW_PARTS]);
        $this->assertSame([], $checker->checkValue(C::FIELD_NAME, '2026_newsletter_xmas'));
    }

    public function testMinimumPartsOnlyForCampaignName()
    {
        $checker = $this->checker(function (Rules $rules) {
            $rules->minNameParts = 3;
        });
        $this->assertSame([], $checker->checkValue(C::FIELD_SOURCE, 'google'));
    }

    public function testPattern()
    {
        $checker = $this->checker(function (Rules $rules) {
            $rules->namePattern = '^20[0-9]{2}-[0-9]{2}_[a-z0-9-]+$';
        });
        $this->assertSame([], $checker->checkValue(C::FIELD_NAME, '2026-12_xmas-sale'));
        $issues = $checker->checkValue(C::FIELD_NAME, 'xmas-sale');
        $this->assertArrayHasKey(C::ISSUE_PATTERN, $issues);
    }

    public function testInvalidPatternIsIgnoredAndDetected()
    {
        $this->assertFalse(Rules::isValidPattern('([a-z'));
        $this->assertTrue(Rules::isValidPattern('^a~b$'));
        $checker = $this->checker(function (Rules $rules) {
            $rules->namePattern = '([a-z';
        });
        $this->assertSame([], $checker->checkValue(C::FIELD_NAME, 'xmas'));
    }

    public function testAllowedSourcesAndMediums()
    {
        $checker = $this->checker(function (Rules $rules) {
            $rules->allowedSources = Rules::parseList("google, newsletter\nlinkedin");
        });
        $this->assertSame([], $checker->checkValue(C::FIELD_SOURCE, 'linkedin'));
        $this->assertArrayHasKey(C::ISSUE_UNKNOWN_SOURCE, $checker->checkValue(C::FIELD_SOURCE, 'fb'));
        $this->assertArrayHasKey(C::ISSUE_UNKNOWN_MEDIUM, $checker->checkValue(C::FIELD_MEDIUM, 'e-mail'));
        // unknown value with wrong case: both issues
        $issues = $checker->checkValue(C::FIELD_MEDIUM, 'Email');
        $this->assertArrayHasKey(C::ISSUE_UPPERCASE, $issues);
        $this->assertArrayNotHasKey(C::ISSUE_UNKNOWN_MEDIUM, $issues);
    }

    public function testEmptyListsSkipTheCheck()
    {
        $checker = $this->checker(function (Rules $rules) {
            $rules->allowedMediums = [];
        });
        $this->assertSame([], $checker->checkValue(C::FIELD_MEDIUM, 'anything'));
    }

    public function testMissingRequiredValue()
    {
        $this->assertArrayHasKey(C::ISSUE_MISSING, $this->checker()->checkValue(C::FIELD_SOURCE, ''));
        $this->assertSame([], $this->checker()->checkValue(C::FIELD_KEYWORD, ''));
        $this->assertSame([], $this->checker()->checkValue(C::FIELD_CONTENT, '  '));
    }

    public function testVariantsPointToMostVisitedValue()
    {
        $variants = $this->checker()->findVariants([
            'spring_sale' => 120,
            'spring-sale' => 8,
            'Spring Sale' => 3,
            'autumn' => 50,
        ]);
        $this->assertSame(['spring-sale' => 'spring_sale', 'Spring Sale' => 'spring_sale'], $variants);
    }

    public function testVariantTiePrefersValidSpelling()
    {
        $variants = $this->checker()->findVariants(['Newsletter' => 5, 'newsletter' => 5]);
        $this->assertSame(['Newsletter' => 'newsletter'], $variants);
    }

    public function testVariantsCanBeSwitchedOff()
    {
        $checker = $this->checker(function (Rules $rules) {
            $rules->detectVariants = false;
        });
        $results = $checker->checkAll([C::FIELD_NAME => ['spring_sale' => 10, 'spring-sale' => 2]]);
        foreach ($results as $result) {
            $this->assertSame([], $result['issues']);
        }
    }

    public function testCheckAllSortsByVisitsAndSuggests()
    {
        $results = $this->checker()->checkAll([
            C::FIELD_NAME => ['Frühlings Aktion' => 4, 'fruehlings_aktion' => 40],
            C::FIELD_MEDIUM => ['E-Mail' => 9],
        ]);

        $this->assertSame('fruehlings_aktion', $results[0]['value']);
        $this->assertSame([], $results[0]['issues']);
        $this->assertSame('', $results[0]['suggestion']);

        $this->assertSame('E-Mail', $results[1]['value']);
        $this->assertSame('e-mail', $results[1]['suggestion']);

        $this->assertSame('Frühlings Aktion', $results[2]['value']);
        $this->assertSame('fruehlings_aktion', $results[2]['issues'][C::ISSUE_VARIANT]);
        $this->assertSame('fruehlings_aktion', $results[2]['suggestion']);
        $this->assertSame(4, $results[2]['visits']);
    }

    /**
     * @dataProvider cleanValueProvider
     */
    public function testCleanValue($input, $expected)
    {
        $this->assertSame($expected, $this->checker()->cleanValue($input));
    }

    public static function cleanValueProvider()
    {
        return [
            ['Frühlings Aktion', 'fruehlings_aktion'],
            ['  Black   Friday  ', 'black_friday'],
            ['sale!!/2026?', 'sale2026'],
            ['__newsletter--xmas__', 'newsletter-xmas'],
            ['Straße', 'strasse'],
            ['already_clean', 'already_clean'],
        ];
    }

    public function testCleanValueWithoutSeparators()
    {
        $checker = $this->checker(function (Rules $rules) {
            $rules->allowedSeparators = '';
        });
        $this->assertSame('blackfriday', $checker->cleanValue('Black Friday'));
    }

    public function testParseListAndCleanSeparators()
    {
        $this->assertSame(['google', 'bing'], Rules::parseList("Google\r\n\n bing ,google"));
        $this->assertSame([], Rules::parseList(null));
        $this->assertSame('_-.', Rules::cleanSeparators('_ -a1._'));
    }
}
