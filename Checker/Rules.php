<?php

/**
 * CampaignNameCheck - Matomo plugin
 *
 * @link https://nam-tran.de
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CampaignNameCheck\Checker;

/**
 * Naming rules for one website. Plain value object without Matomo dependencies,
 * so the checking logic can be unit tested in isolation.
 */
class Rules
{
    /** @var bool */
    public $requireLowercase = true;

    /** @var bool */
    public $forbidWhitespace = true;

    /** @var bool */
    public $asciiOnly = true;

    /**
     * Characters (besides a-z and 0-9) that may be used as separators.
     * @var string
     */
    public $allowedSeparators = '_-';

    /**
     * Allowed values for the campaign source. Empty list = no check.
     * @var string[]
     */
    public $allowedSources = [];

    /**
     * Allowed values for the campaign medium. Empty list = no check.
     * @var string[]
     */
    public $allowedMediums = [];

    /**
     * Minimum number of parts in the campaign name, split by the allowed separators. 0 = no check.
     * @var int
     */
    public $minNameParts = 0;

    /**
     * Optional regular expression (without delimiters) the campaign name must match.
     * @var string
     */
    public $namePattern = '';

    /** @var bool */
    public $detectVariants = true;

    /**
     * Fields that must not be empty, if the data source records them.
     * @var string[]
     */
    public $requiredFields = [CampaignValueChecker::FIELD_NAME, CampaignValueChecker::FIELD_SOURCE, CampaignValueChecker::FIELD_MEDIUM];

    /**
     * Splits a textarea value (one entry per line, commas also accepted) into a clean, lowercased list.
     *
     * @param string|null $text
     * @return string[]
     */
    public static function parseList($text)
    {
        if (!is_string($text) || trim($text) === '') {
            return [];
        }
        $parts = preg_split('/[\r\n,]+/', $text);
        $list = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part !== '') {
                $list[] = mb_strtolower($part, 'UTF-8');
            }
        }
        return array_values(array_unique($list));
    }

    /**
     * Keeps only characters that are valid as separators: punctuation, no letters, digits or whitespace.
     *
     * @param string|null $separators
     * @return string
     */
    public static function cleanSeparators($separators)
    {
        if (!is_string($separators)) {
            return '';
        }
        $clean = '';
        $length = strlen($separators);
        for ($i = 0; $i < $length; $i++) {
            $char = $separators[$i];
            if (ctype_punct($char) && strpos($clean, $char) === false) {
                $clean .= $char;
            }
        }
        return $clean;
    }

    /**
     * Returns true if the given pattern can be compiled as a regular expression.
     *
     * @param string $pattern
     * @return bool
     */
    public static function isValidPattern($pattern)
    {
        if (!is_string($pattern) || $pattern === '') {
            return true;
        }
        return @preg_match(self::wrapPattern($pattern), '') !== false;
    }

    /**
     * @param string $pattern
     * @return string
     */
    public static function wrapPattern($pattern)
    {
        return '~' . str_replace('~', '\~', $pattern) . '~u';
    }
}
