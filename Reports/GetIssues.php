<?php

/**
 * CampaignNameCheck - Matomo plugin
 *
 * @link https://nam-tran.de
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CampaignNameCheck\Reports;

use Piwik\Common;
use Piwik\Piwik;
use Piwik\Plugin\Report;
use Piwik\Plugin\ViewDataTable;
use Piwik\Plugins\CampaignNameCheck\API;
use Piwik\Plugins\CoreVisualizations\Visualizations\HtmlTable;

/**
 * Report "Campaign name check": every campaign value that does not follow the naming scheme.
 */
class GetIssues extends Report
{
    protected function init()
    {
        parent::init();

        $this->categoryId = 'Referrers_Referrers';
        $this->subcategoryId = 'CampaignNameCheck_SubcategoryName';
        $this->name = Piwik::translate('CampaignNameCheck_ReportName');
        $this->documentation = Piwik::translate('CampaignNameCheck_ReportDocumentation');
        $this->metrics = ['nb_visits'];
        $this->processedMetrics = [];
        $this->order = 1;
        $this->dimension = null;
    }

    public function getDefaultTypeViewDataTable()
    {
        return HtmlTable::ID;
    }

    public function alwaysUseDefaultViewDataTable()
    {
        return true;
    }

    public function configureView(ViewDataTable $view)
    {
        $view->config->addTranslations([
            'label' => Piwik::translate('CampaignNameCheck_ColumnValue'),
            'field' => Piwik::translate('CampaignNameCheck_ColumnField'),
            'issues' => Piwik::translate('CampaignNameCheck_ColumnIssues'),
            'suggestion' => Piwik::translate('CampaignNameCheck_ColumnSuggestion'),
            'nb_visits' => Piwik::translate('General_ColumnNbVisits'),
        ]);
        $view->config->columns_to_display = ['label', 'field', 'issues', 'suggestion', 'nb_visits'];
        $view->config->show_search = true;
        $view->config->show_exclude_low_population = false;
        $view->config->show_table_all_columns = false;
        $view->config->show_goals = false;
        $view->config->show_insights = false;
        $view->config->show_pie_chart = false;
        $view->config->show_bar_chart = false;
        $view->config->show_tag_cloud = false;
        $view->config->disable_row_evolution = true;
        $view->config->no_data_message = Piwik::translate('CampaignNameCheck_NoIssues');
        $view->requestConfig->filter_sort_column = 'nb_visits';
        $view->requestConfig->filter_sort_order = 'desc';
        $view->requestConfig->filter_limit = 25;

        $idSite = Common::getRequestVar('idSite', 0, 'int');
        if ($idSite > 0) {
            $view->config->show_footer_message = $this->getDataSourceMessage($idSite);
        }
    }

    private function getDataSourceMessage($idSite)
    {
        try {
            $source = API::getInstance()->getDataSource($idSite);
        } catch (\Exception $e) {
            return '';
        }

        if ($source['source'] === API::SOURCE_MCR) {
            $message = Piwik::translate('CampaignNameCheck_DataSourceMcr');
            if (!$source['keepsCase']) {
                $message .= ' ' . Piwik::translate('CampaignNameCheck_DataSourceLowercased');
            }
        } else {
            $message = Piwik::translate('CampaignNameCheck_DataSourceCore') . ' '
                . Piwik::translate('CampaignNameCheck_DataSourceLowercased');
        }
        $message .= ' ' . Piwik::translate('CampaignNameCheck_SettingsHint');

        return htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    }
}
