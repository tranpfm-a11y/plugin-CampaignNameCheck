<?php

/**
 * CampaignNameCheck - Matomo plugin
 *
 * @link https://nam-tran.de
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CampaignNameCheck;

/**
 * Checks campaign names and campaign parameters against a naming scheme per website.
 * The plugin only reads archived campaign reports. It stores no data of its own besides
 * the website settings and makes no external requests.
 */
class CampaignNameCheck extends \Piwik\Plugin
{
    public function registerEvents()
    {
        return [
            'AssetManager.getStylesheetFiles' => 'getStylesheetFiles',
        ];
    }

    public function getStylesheetFiles(&$stylesheets)
    {
        $stylesheets[] = 'plugins/CampaignNameCheck/stylesheets/campaignnamecheck.less';
    }
}
