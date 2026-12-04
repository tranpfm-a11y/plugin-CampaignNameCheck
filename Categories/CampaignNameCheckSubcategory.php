<?php

/**
 * CampaignNameCheck - Matomo plugin
 *
 * @link https://nam-tran.de
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CampaignNameCheck\Categories;

use Piwik\Category\Subcategory;
use Piwik\Piwik;

class CampaignNameCheckSubcategory extends Subcategory
{
    protected $categoryId = 'Referrers_Referrers';
    protected $id = 'CampaignNameCheck_SubcategoryName';
    protected $order = 45;

    public function getHelp()
    {
        return '<p>' . Piwik::translate('CampaignNameCheck_SubcategoryHelp') . '</p>';
    }
}
