<?php

/**
 * CampaignNameCheck - Matomo plugin
 *
 * @link https://nam-tran.de
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CampaignNameCheck\Checker;

/**
 * Checks campaign values (name, source, medium, keyword, content) against a naming scheme.
 * No Matomo dependencies: input are plain arrays, output are plain arrays.
 */
class CampaignValueChecker
{
    const FIELD_NAME = 'name';
    const FIELD_SOURCE = 'source';
    const FIELD_MEDIUM = 'medium';
    const FIELD_KEYWORD = 'keyword';
    const FIELD_CONTENT = 'content';

    const ISSUE_MISSING = 'missing';
    const ISSUE_UPPERCASE = 'uppercase';
    const ISSUE_WHITESPACE = 'whitespace';
    const ISSUE_NON_ASCII = 'non_ascii';
    const ISSUE_INVALID_CHARS = 'invalid_chars';
    const ISSUE_EMPTY_PART = 'empty_part';
    const ISSUE_TOO_FEW_PARTS = 'too_few_parts';
    const ISSUE_PATTERN = 'pattern';
    const ISSUE_UNKNOWN_SOURCE = 'unknown_source';
    const ISSUE_UNKNOWN_MEDIUM = 'unknown_medium';
    const ISSUE_VARIANT = 'variant';

    /** @var Rules */
    private $rules;

    public function __construct(Rules $rules)
    {
        $this->rules = $rules;
    }

    /**
     * Checks all values of all fields.
     *
     * @param array $valuesByField  [field => [value => visits]]
     * @return array  list of ['field', 'value', 'visits', 'issues' => [code => detail], 'suggestion']
     */
    public function checkAll(array $valuesByField)
    {
        $results = [];
        foreach ($valuesByField as $field => $values) {
            $variants = $this->rules->detectVariants ? $this->findVariants($values) : [];
            foreach ($values as $value => $visits) {
                $value = (string) $value;
                $issues = $this->checkValue($field, $value);
                if (isset($variants[$value])) {
                    $issues[self::ISSUE_VARIANT] = $variants[$value];
                }
                $results[] = [
                    'field' => $field,
                    'value' => $value,
                    'visits' => (int) $visits,
                    'issues' => $issues,
                    'suggestion' => $this->buildSuggestion($field, $value, $issues),
                ];
            }
        }

        usort($results, function ($a, $b) {
            if ($a['visits'] === $b['visits']) {
                return strcmp($a['field'] . $a['value'], $b['field'] . $b['value']);
            }
            return $a['visits'] < $b['visits'] ? 1 : -1;
        });

        return $results;
    }

    /**
     * Checks a single value. Returns [issueCode => detail] where detail is a string or null.
     *
     * @param string $field
     * @param string $value
     * @return array
     */
    public function checkValue($field, $value)
    {
        $issues = [];
        $value = (string) $value;

        if (trim($value) === '') {
            if (in_array($field, $this->rules->requiredFields, true)) {
                $issues[self::ISSUE_MISSING] = null;
            }
            return $issues;
        }

        if ($this->rules->requireLowercase && $value !== mb_strtolower($value, 'UTF-8')) {
            $issues[self::ISSUE_UPPERCASE] = null;
        }

        if ($this->rules->forbidWhitespace && preg_match('/\s/u', $value)) {
            $issues[self::ISSUE_WHITESPACE] = null;
        }

        if ($this->rules->asciiOnly && preg_match('/[^\x00-\x7F]/', $value)) {
            $issues[self::ISSUE_NON_ASCII] = null;
        }

        $invalid = $this->findInvalidCharacters($value);
        if ($invalid !== '') {
            $issues[self::ISSUE_INVALID_CHARS] = $invalid;
        }

        if ($field === self::FIELD_NAME) {
            $issues = array_merge($issues, $this->checkNameStructure($value));
        }

        $normalized = mb_strtolower(trim($value), 'UTF-8');
        if ($field === self::FIELD_SOURCE && !empty($this->rules->allowedSources)
            && !in_array($normalized, $this->rules->allowedSources, true)) {
            $issues[self::ISSUE_UNKNOWN_SOURCE] = null;
        }
        if ($field === self::FIELD_MEDIUM && !empty($this->rules->allowedMediums)
            && !in_array($normalized, $this->rules->allowedMediums, true)) {
            $issues[self::ISSUE_UNKNOWN_MEDIUM] = null;
        }

        return $issues;
    }

    /**
     * Characters that are neither letters, digits, allowed separators nor already reported
     * as whitespace or non-ASCII. Returned as a string of unique characters.
     *
     * @param string $value
     * @return string
     */
    private function findInvalidCharacters($value)
    {
        $allowed = 'a-zA-Z0-9' . preg_quote($this->rules->allowedSeparators, '/');
        // whitespace and non-ASCII characters have their own issue codes
        $rest = preg_replace('/[' . $allowed . ']|\s|[^\x00-\x7F]/u', '', $value);
        if ($rest === null || $rest === '') {
            return '';
        }
        return implode('', array_unique(str_split($rest)));
    }

    /**
     * @param string $value
     * @return array
     */
    private function checkNameStructure($value)
    {
        $issues = [];
        $separators = $this->rules->allowedSeparators;

        if ($separators !== '') {
            $parts = preg_split('/[' . preg_quote($separators, '/') . ']/', $value);
            $nonEmpty = array_filter($parts, function ($part) {
                return trim($part) !== '';
            });
            if (count($parts) > 1 && count($nonEmpty) < count($parts)) {
                $issues[self::ISSUE_EMPTY_PART] = null;
            }
            if ($this->rules->minNameParts > 0 && count($nonEmpty) < $this->rules->minNameParts) {
                $issues[self::ISSUE_TOO_FEW_PARTS] = (string) $this->rules->minNameParts;
            }
        } elseif ($this->rules->minNameParts > 1) {
            $issues[self::ISSUE_TOO_FEW_PARTS] = (string) $this->rules->minNameParts;
        }

        if ($this->rules->namePattern !== '' && Rules::isValidPattern($this->rules->namePattern)
            && !preg_match(Rules::wrapPattern($this->rules->namePattern), $value)) {
            $issues[self::ISSUE_PATTERN] = $this->rules->namePattern;
        }

        return $issues;
    }

    /**
     * Finds values that differ only in case, whitespace, accents or separators.
     * Every value except the most visited one of a group is reported as variant of that one.
     *
     * @param array $values [value => visits]
     * @return array [value => dominantValue]
     */
    public function findVariants(array $values)
    {
        $groups = [];
        foreach ($values as $value => $visits) {
            $value = (string) $value;
            if (trim($value) === '') {
                continue;
            }
            $groups[$this->variantKey($value)][$value] = (int) $visits;
        }

        $variants = [];
        foreach ($groups as $members) {
            if (count($members) < 2) {
                continue;
            }
            // most visits first; ties: prefer the value that already follows the rules, then alphabetical
            $keys = array_keys($members);
            usort($keys, function ($a, $b) use ($members) {
                if ($members[$a] !== $members[$b]) {
                    return $members[$a] < $members[$b] ? 1 : -1;
                }
                $aClean = $a === $this->cleanValue($a) ? 0 : 1;
                $bClean = $b === $this->cleanValue($b) ? 0 : 1;
                if ($aClean !== $bClean) {
                    return $aClean - $bClean;
                }
                return strcmp($a, $b);
            });
            $dominant = array_shift($keys);
            foreach ($keys as $key) {
                $variants[(string) $key] = (string) $dominant;
            }
        }

        return $variants;
    }

    /**
     * @param string $value
     * @return string
     */
    private function variantKey($value)
    {
        $key = $this->transliterate(mb_strtolower(trim($value), 'UTF-8'));
        return preg_replace('/[^a-z0-9]+/', '', $key);
    }

    /**
     * Suggests a corrected value, or '' if nothing needs to change.
     *
     * @param string $field
     * @param string $value
     * @param array $issues
     * @return string
     */
    public function buildSuggestion($field, $value, array $issues)
    {
        if (empty($issues) || isset($issues[self::ISSUE_MISSING])) {
            return '';
        }
        if (isset($issues[self::ISSUE_VARIANT])) {
            return $this->cleanValue($issues[self::ISSUE_VARIANT]);
        }
        $clean = $this->cleanValue($value);
        return $clean === $value ? '' : $clean;
    }

    /**
     * Applies the formatting rules to a value: lowercase, separators instead of whitespace,
     * transliteration, removal of invalid characters.
     *
     * @param string $value
     * @return string
     */
    public function cleanValue($value)
    {
        $rules = $this->rules;
        $separator = $rules->allowedSeparators !== '' ? $rules->allowedSeparators[0] : '';
        $clean = trim((string) $value);

        if ($rules->requireLowercase) {
            $clean = mb_strtolower($clean, 'UTF-8');
        }
        if ($rules->forbidWhitespace) {
            $clean = preg_replace('/\s+/u', $separator, $clean);
        }
        if ($rules->asciiOnly) {
            $clean = $this->transliterate($clean);
        }

        $allowed = 'a-zA-Z0-9' . preg_quote($rules->allowedSeparators, '/');
        if (!$rules->forbidWhitespace) {
            $allowed .= '\s';
        }
        $pattern = $rules->asciiOnly ? '/[^' . $allowed . ']/u' : '/[^' . $allowed . '\x{80}-\x{10FFFF}]/u';
        $clean = preg_replace($pattern, '', $clean);

        if ($rules->allowedSeparators !== '') {
            $quoted = preg_quote($rules->allowedSeparators, '/');
            // collapse runs of separators and trim them at both ends
            $clean = preg_replace('/([' . $quoted . '])[' . $quoted . ']+/', '$1', $clean);
            $clean = trim($clean, $rules->allowedSeparators);
        }

        return (string) $clean;
    }

    /**
     * @param string $value
     * @return string
     */
    private function transliterate($value)
    {
        $map = [
            'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
            'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue',
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a',
            'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ý' => 'y', 'ÿ' => 'y',
        ];
        return strtr($value, $map);
    }
}
