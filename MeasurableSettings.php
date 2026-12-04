<?php

/**
 * CampaignNameCheck - Matomo plugin
 *
 * @link https://nam-tran.de
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CampaignNameCheck;

use Piwik\Piwik;
use Piwik\Plugins\CampaignNameCheck\Checker\Rules;
use Piwik\Settings\Setting;
use Piwik\Settings\FieldConfig;

/**
 * Naming scheme per website. Shown in "Administration > Websites > Manage" when editing a website.
 */
class MeasurableSettings extends \Piwik\Settings\Measurable\MeasurableSettings
{
    const DEFAULT_MEDIUMS = "cpc\ndisplay\nemail\nsocial\npaid_social\naffiliate\nreferral\nvideo\nprint\nqr";

    /** @var Setting */
    public $requireLowercase;

    /** @var Setting */
    public $forbidWhitespace;

    /** @var Setting */
    public $asciiOnly;

    /** @var Setting */
    public $allowedSeparators;

    /** @var Setting */
    public $allowedSources;

    /** @var Setting */
    public $allowedMediums;

    /** @var Setting */
    public $minNameParts;

    /** @var Setting */
    public $namePattern;

    /** @var Setting */
    public $detectVariants;

    protected function init()
    {
        $this->requireLowercase = $this->makeBool('requireLowercase', true, 'SettingRequireLowercase');
        $this->forbidWhitespace = $this->makeBool('forbidWhitespace', true, 'SettingForbidWhitespace');
        $this->asciiOnly = $this->makeBool('asciiOnly', true, 'SettingAsciiOnly');

        $this->allowedSeparators = $this->makeSetting('allowedSeparators', '_-', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $field->title = Piwik::translate('CampaignNameCheck_SettingAllowedSeparators');
            $field->inlineHelp = Piwik::translate('CampaignNameCheck_SettingAllowedSeparatorsHelp');
            $field->uiControl = FieldConfig::UI_CONTROL_TEXT;
            $field->transform = function ($value) {
                return Rules::cleanSeparators($value);
            };
        });

        $this->allowedSources = $this->makeList('allowedSources', '', 'SettingAllowedSources');
        $this->allowedMediums = $this->makeList('allowedMediums', self::DEFAULT_MEDIUMS, 'SettingAllowedMediums');

        $this->minNameParts = $this->makeSetting('minNameParts', 0, FieldConfig::TYPE_INT, function (FieldConfig $field) {
            $field->title = Piwik::translate('CampaignNameCheck_SettingMinNameParts');
            $field->inlineHelp = Piwik::translate('CampaignNameCheck_SettingMinNamePartsHelp');
            $field->uiControl = FieldConfig::UI_CONTROL_TEXT;
            $field->validate = function ($value) {
                if (!is_numeric($value) || (int) $value < 0 || (int) $value > 20) {
                    throw new \Exception(Piwik::translate('CampaignNameCheck_SettingMinNamePartsInvalid'));
                }
            };
        });

        $this->namePattern = $this->makeSetting('namePattern', '', FieldConfig::TYPE_STRING, function (FieldConfig $field) {
            $field->title = Piwik::translate('CampaignNameCheck_SettingNamePattern');
            $field->inlineHelp = Piwik::translate('CampaignNameCheck_SettingNamePatternHelp');
            $field->uiControl = FieldConfig::UI_CONTROL_TEXT;
            $field->validate = function ($value) {
                if (strlen((string) $value) > 500 || !Rules::isValidPattern(trim((string) $value))) {
                    throw new \Exception(Piwik::translate('CampaignNameCheck_SettingNamePatternInvalid'));
                }
            };
            $field->transform = function ($value) {
                return trim((string) $value);
            };
        });

        $this->detectVariants = $this->makeBool('detectVariants', true, 'SettingDetectVariants');
    }

    /**
     * Builds the rules object used by the checker.
     *
     * @return Rules
     */
    public function getRules()
    {
        $rules = new Rules();
        $rules->requireLowercase = (bool) $this->requireLowercase->getValue();
        $rules->forbidWhitespace = (bool) $this->forbidWhitespace->getValue();
        $rules->asciiOnly = (bool) $this->asciiOnly->getValue();
        $rules->allowedSeparators = Rules::cleanSeparators($this->allowedSeparators->getValue());
        $rules->allowedSources = Rules::parseList($this->allowedSources->getValue());
        $rules->allowedMediums = Rules::parseList($this->allowedMediums->getValue());
        $rules->minNameParts = max(0, (int) $this->minNameParts->getValue());
        $rules->namePattern = (string) $this->namePattern->getValue();
        $rules->detectVariants = (bool) $this->detectVariants->getValue();
        return $rules;
    }

    private function makeBool($name, $default, $translationKey)
    {
        return $this->makeSetting($name, $default, FieldConfig::TYPE_BOOL, function (FieldConfig $field) use ($translationKey) {
            $field->title = Piwik::translate('CampaignNameCheck_' . $translationKey);
            $field->inlineHelp = Piwik::translate('CampaignNameCheck_' . $translationKey . 'Help');
            $field->uiControl = FieldConfig::UI_CONTROL_CHECKBOX;
        });
    }

    private function makeList($name, $default, $translationKey)
    {
        return $this->makeSetting($name, $default, FieldConfig::TYPE_STRING, function (FieldConfig $field) use ($translationKey) {
            $field->title = Piwik::translate('CampaignNameCheck_' . $translationKey);
            $field->inlineHelp = Piwik::translate('CampaignNameCheck_' . $translationKey . 'Help');
            $field->uiControl = FieldConfig::UI_CONTROL_TEXTAREA;
            $field->validate = function ($value) {
                if (strlen((string) $value) > 5000) {
                    throw new \Exception(Piwik::translate('CampaignNameCheck_SettingListTooLong'));
                }
            };
        });
    }
}
