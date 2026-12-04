<?php

/**
 * CampaignNameCheck - Matomo plugin
 *
 * @link https://nam-tran.de
 * @license http://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\CampaignNameCheck;

use Piwik\API\Request;
use Piwik\DataTable;
use Piwik\DataTable\Row;
use Piwik\Db;
use Piwik\Metrics;
use Piwik\Period;
use Piwik\Period\Factory as PeriodFactory;
use Piwik\Period\Range;
use Piwik\Piwik;
use Piwik\Plugin\Manager;
use Piwik\Plugins\CampaignNameCheck\Checker\CampaignValueChecker;
use Piwik\Segment;
use Piwik\Site;

/**
 * Checks campaign names and campaign parameters of a website against the naming scheme
 * configured in the website settings. Runs only inside Matomo: no external requests, no data
 * stored besides the website settings.
 *
 * Data sources:
 * - Without "Marketing Campaigns Reporting": the archived core report Referrers.getCampaigns
 *   (campaign name and keyword, lowercased by Matomo).
 * - With "Marketing Campaigns Reporting": the campaign columns of the visit log for the selected
 *   period, grouped case-sensitively, so capital letters and missing values stay visible
 *   (archived reports merge values that differ only in case). Limited to MAX_COMBINATIONS rows.
 *
 * @method static \Piwik\Plugins\CampaignNameCheck\API getInstance()
 */
class API extends \Piwik\Plugin\API
{
    const SOURCE_MCR = 'MarketingCampaignsReporting';
    const SOURCE_CORE = 'Referrers';

    /** Maximum number of distinct campaign value combinations read from the visit log. */
    const MAX_COMBINATIONS = 5000;

    /** Columns of Marketing Campaigns Reporting in log_visit, by field. */
    const MCR_COLUMNS = [
        CampaignValueChecker::FIELD_NAME => 'campaign_name',
        CampaignValueChecker::FIELD_SOURCE => 'campaign_source',
        CampaignValueChecker::FIELD_MEDIUM => 'campaign_medium',
        CampaignValueChecker::FIELD_KEYWORD => 'campaign_keyword',
        CampaignValueChecker::FIELD_CONTENT => 'campaign_content',
    ];

    /**
     * Returns every campaign value that does not follow the naming scheme of the website.
     *
     * @param int $idSite
     * @param string $period
     * @param string $date
     * @param bool|string $segment
     * @param bool|int $showAll  also return values without issues
     * @return DataTable
     */
    public function getIssues($idSite, $period, $date, $segment = false, $showAll = false)
    {
        Piwik::checkUserHasViewAccess($idSite);
        $idSite = (int) $idSite;

        $settings = new MeasurableSettings($idSite);
        $checker = new CampaignValueChecker($settings->getRules());

        if ($this->isMarketingCampaignsReportingActive()) {
            $values = $this->collectFromVisitLog($idSite, $period, $date, $segment);
        } else {
            $values = $this->collectFromCoreReport($idSite, $period, $date, $segment);
        }
        $results = $checker->checkAll($values);

        $table = new DataTable();
        foreach ($results as $result) {
            if (empty($result['issues']) && !$showAll) {
                continue;
            }
            $table->addRowFromArray([
                Row::COLUMNS => [
                    'label' => $result['value'] === '' ? Piwik::translate('CampaignNameCheck_EmptyValue') : $result['value'],
                    'field' => Piwik::translate('CampaignNameCheck_Field_' . $result['field']),
                    'issues' => $this->describeIssues($result['issues']),
                    'suggestion' => $result['suggestion'],
                    'nb_visits' => $result['visits'],
                ],
                Row::METADATA => [
                    'field_code' => $result['field'],
                    'issue_codes' => implode(',', array_keys($result['issues'])),
                ],
            ]);
        }

        return $table;
    }

    /**
     * Returns which data source is used and whether it keeps the case of campaign values.
     *
     * @param int $idSite
     * @return array
     */
    public function getDataSource($idSite)
    {
        Piwik::checkUserHasViewAccess($idSite);

        $useMcr = $this->isMarketingCampaignsReportingActive();
        return [
            'source' => $useMcr ? self::SOURCE_MCR : self::SOURCE_CORE,
            'keepsCase' => $useMcr && $this->doesMarketingCampaignsReportingKeepCase(),
            'fields' => $useMcr
                ? array_keys(self::MCR_COLUMNS)
                : [CampaignValueChecker::FIELD_NAME, CampaignValueChecker::FIELD_KEYWORD],
        ];
    }

    /**
     * Reads the campaign columns of Marketing Campaigns Reporting from the visit log,
     * grouped case-sensitively.
     *
     * @return array [field => [value => visits]]
     */
    private function collectFromVisitLog($idSite, $period, $date, $segment)
    {
        $timezone = Site::getTimezoneFor($idSite);
        if (Period::isMultiplePeriod($date, $period)) {
            $periodObj = new Range($period, $date, $timezone);
        } else {
            $periodObj = PeriodFactory::build($period, $date, $timezone);
        }
        $start = $periodObj->getDateTimeStart()->setTimezone($timezone);
        $end = $periodObj->getDateTimeEnd()->setTimezone($timezone);

        $select = [];
        $groupBy = [];
        foreach (self::MCR_COLUMNS as $field => $column) {
            // CAST AS BINARY keeps values apart that differ only in case
            $select[] = sprintf('CAST(log_visit.%s AS BINARY) AS %s', $column, $field);
            $groupBy[] = sprintf('CAST(log_visit.%s AS BINARY)', $column);
        }
        $select[] = 'COUNT(*) AS visits';

        $where = 'log_visit.idsite = ? AND log_visit.visit_last_action_time >= ? AND log_visit.visit_last_action_time <= ?'
            . ' AND (log_visit.campaign_name IS NOT NULL OR log_visit.campaign_source IS NOT NULL'
            . ' OR log_visit.campaign_medium IS NOT NULL)';
        $bind = [$idSite, $start->getDatetime(), $end->getDatetime()];

        $segmentObj = new Segment($segment === false ? '' : (string) $segment, [$idSite], $start, $end);
        $query = $segmentObj->getSelectQuery(
            implode(', ', $select),
            'log_visit',
            $where,
            $bind,
            'visits DESC',
            implode(', ', $groupBy),
            self::MAX_COMBINATIONS
        );
        $rows = Db::getReader()->fetchAll($query['sql'], $query['bind']);

        $values = array_fill_keys(array_keys(self::MCR_COLUMNS), []);
        foreach ($rows as $row) {
            $visits = (int) $row['visits'];
            foreach (array_keys(self::MCR_COLUMNS) as $field) {
                $value = isset($row[$field]) ? (string) $row[$field] : '';
                $values[$field][$value] = (isset($values[$field][$value]) ? $values[$field][$value] : 0) + $visits;
            }
        }
        return $values;
    }

    /**
     * Reads campaign names and keywords from the archived core report Referrers.getCampaigns.
     *
     * @return array [field => [value => visits]]
     */
    private function collectFromCoreReport($idSite, $period, $date, $segment)
    {
        $values = [
            CampaignValueChecker::FIELD_NAME => [],
            CampaignValueChecker::FIELD_KEYWORD => [],
        ];

        $table = Request::processRequest('Referrers.getCampaigns', [
            'idSite' => $idSite,
            'period' => $period,
            'date' => $date,
            'segment' => $segment === false ? '' : $segment,
            'format' => 'original',
            'filter_limit' => -1,
            'disable_generic_filters' => 1,
            'disable_queued_filters' => 1,
            'expanded' => 1,
        ], []);

        $this->forEachTable($table, function (DataTable $campaigns) use (&$values) {
            $this->addRowsToValues($campaigns, $values[CampaignValueChecker::FIELD_NAME]);
            foreach ($campaigns->getRows() as $row) {
                // keywords are stored as subtables of the campaign names
                $subtable = $row->getSubtable();
                if ($subtable instanceof DataTable) {
                    $this->addRowsToValues($subtable, $values[CampaignValueChecker::FIELD_KEYWORD]);
                }
            }
        });

        return $values;
    }

    /**
     * Calls $callback for every DataTable, also inside a DataTable\Map (e.g. multiple periods).
     */
    private function forEachTable($table, callable $callback)
    {
        if ($table instanceof DataTable\Map) {
            foreach ($table->getDataTables() as $child) {
                $this->forEachTable($child, $callback);
            }
        } elseif ($table instanceof DataTable) {
            $callback($table);
        }
    }

    private function addRowsToValues(DataTable $dataTable, array &$target)
    {
        foreach ($dataTable->getRows() as $row) {
            $label = $row->getColumn('label');
            if ($label === false || $label === null || $label === DataTable::LABEL_SUMMARY_ROW
                || $label === DataTable::LABEL_TOTALS_ROW) {
                continue;
            }
            $label = (string) $label;
            $visits = $row->getColumn('nb_visits');
            if ($visits === false) {
                $visits = $row->getColumn(Metrics::INDEX_NB_VISITS);
            }
            $visits = (int) $visits;
            $target[$label] = isset($target[$label]) ? $target[$label] + $visits : $visits;
        }
    }

    private function describeIssues(array $issues)
    {
        $texts = [];
        foreach ($issues as $code => $detail) {
            $key = 'CampaignNameCheck_Issue_' . $code;
            $texts[] = $detail === null ? Piwik::translate($key) : Piwik::translate($key, [$detail]);
        }
        return implode('; ', $texts);
    }

    private function isMarketingCampaignsReportingActive()
    {
        return Manager::getInstance()->isPluginActivated('MarketingCampaignsReporting');
    }

    private function doesMarketingCampaignsReportingKeepCase()
    {
        $class = 'Piwik\Plugins\MarketingCampaignsReporting\SystemSettings';
        if (!class_exists($class)) {
            return false;
        }
        try {
            $settings = new $class();
            return isset($settings->doNotChangeCaseOfUtmParameters)
                && (bool) $settings->doNotChangeCaseOfUtmParameters->getValue();
        } catch (\Exception $e) {
            return false;
        }
    }
}
