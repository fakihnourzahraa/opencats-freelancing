<?php
/*
 * RecruitmentAnalyticsUI.php
 * Added for IBC. Ported to the Chart.js version of OpenCATS:
 * charts are built here and rendered inline with Charts::render(),
 * instead of being drawn as  images by the graphs module.
 */

include_once(LEGACY_ROOT . '/lib/RecruitmentAnalytics.php');
include_once(LEGACY_ROOT . '/lib/Charts.php');


class RecruitmentAnalyticsUI extends UserInterface
{
    public function __construct()
    {
        parent::__construct();

        $this->_authenticationRequired = true;
        $this->_moduleDirectory = 'recruitmentanalytics';
        $this->_moduleName = 'recruitmentanalytics';
        $this->_moduleTabText = 'Analytics';
        $this->_subTabs = array(
            'Funnel' => CATSUtility::getIndexName() . '?m=recruitmentanalytics&a=funnel'
        );
    }


    public function handleRequest()
    {
        $action = $this->getAction();

        if (!eval(Hooks::get('RECRUITMENTANALYTICS_HANDLE_REQUEST'))) return;

        switch ($action)
        {
            case 'funnel':
            default:
                $this->funnel();
                break;
        }
    }

    private function funnel()
    {
        $jobOrderID = null;
        $companyID = null;

        if ($this->isOptionalIDValid('jobOrderID', $_GET))
        {
            $jobOrderID = (int) $_GET['jobOrderID'];
        }

        if ($this->isOptionalIDValid('companyID', $_GET))
        {
            $companyID = (int) $_GET['companyID'];
        }

        /* The new OpenCATS has no site ID on UserInterface. */
        $recruitmentAnalytics = new RecruitmentAnalytics();

        /* The Role list only holds the applied company's job orders. If the
         * applied Role belongs to another company (Company was changed after
         * a Role was picked), drop the Role so the results aren't empty. */
        $filterOptions = $recruitmentAnalytics->getFilterOptions($companyID);

        if ($companyID !== null && $jobOrderID !== null &&
            !isset($filterOptions['jobOrders'][$jobOrderID]))
        {
            $jobOrderID = null;
        }

        $filterString = $this->buildFilterString($companyID, $jobOrderID);

        $funnelChartHTML = Charts::render(
            'recruitment-funnel',
            $this->buildFunnelChart($recruitmentAnalytics, $filterString)
        );
        $timeInStageChartHTML = Charts::render(
            'time-in-stage',
            $this->buildTimeInStageChart($recruitmentAnalytics, $filterString)
        );

        $operationalMetrics = $recruitmentAnalytics->getOperationalMetrics($filterString);
        $applicationsByRole = $recruitmentAnalytics->getApplicationsByRole($filterString);
        $funnelEffectiveness = $recruitmentAnalytics->getFunnelEffectiveness($filterString);

        $this->_template->assign('active', $this);
        $this->_template->assign('jobOrderID', $jobOrderID);
        $this->_template->assign('funnelChartHTML', $funnelChartHTML);
        $this->_template->assign('timeInStageChartHTML', $timeInStageChartHTML);
        $this->_template->assign('candidatesCount', $operationalMetrics['candidatesCount']);
        $this->_template->assign('timeToHire', $operationalMetrics['timeToHire']);
        $this->_template->assign('overallAcceptanceRate', $operationalMetrics['overallAcceptanceRate']);
        $this->_template->assign('offerAcceptanceRate', $operationalMetrics['offerAcceptanceRate']);
        $this->_template->assign('sourceOfHire', $operationalMetrics['sourceOfHire']);
        $this->_template->assign('funnelEffectiveness', $funnelEffectiveness);
        $this->_template->assign('applicationsByRole', $applicationsByRole);
        $this->_template->assign('filterOptions', $filterOptions);
        $this->_template->assign('selectedFilters', $this->getSelectedFilterValues($companyID, $jobOrderID));

        if (!eval(Hooks::get('RECRUITMENTANALYTICS_FUNNEL'))) return;

        $this->_template->display('./modules/recruitmentanalytics/Funnel.tpl');
    }

    /**
     * Stage counts for the funnel chart. Each bar also carries its
     * percentage of the previous stage (first stage = 100%), shown in the
     * tooltip and the values table, as the funnel label did.
     */
    private function buildFunnelChart($recruitmentAnalytics, $filterString)
    {
        $labels = array();
        $values = array();

        foreach ($recruitmentAnalytics->getRecruitmentFunnelData($filterString) as $row)
        {
            $labels[] = $row['stage'];
            $values[] = (int) $row['count'];
        }

        /* No data: still list every stage at zero, so the values table
         * shows the stage names. Charts::render() shows its own
         * "No data to chart" message when every value is zero. */
        if (empty($labels))
        {
            $labels = $this->getInterviewStages($recruitmentAnalytics);
            $values = array_fill(0, count($labels), 0);
        }

        $chart = Charts::comparison(
            'Recruitment Funnel',
            $labels,
            $values
        );

        /* Read by js/recruitmentAnalyticsCharts.js: bold "count (percent%)" on each bar. */
        $chart['valueLabels'] = true;

        $chart['percentageLabel'] = 'of previous stage';
        $chart['percentages'] = array();

        foreach ($values as $index => $value)
        {
            if ($index === 0)
            {
                $chart['percentages'][] = $value > 0 ? 100 : 0;
                continue;
            }

            $previous = $values[$index - 1];
            $chart['percentages'][] = $previous > 0 ? (int) round($value / $previous * 100) : 0;
        }

        return $chart;
    }

    /**
     * Average days per stage. Built by hand rather than with
     * Charts::comparison(), because comparison() casts values to whole
     * numbers and these are averages.
     */
    private function buildTimeInStageChart($recruitmentAnalytics, $filterString)
    {
        $labels = array();
        $values = array();

        $timeInStageData = $recruitmentAnalytics->getTimeInStageData($filterString);
        $aggregate = isset($timeInStageData['aggregate']) ? $timeInStageData['aggregate'] : array();

        foreach ($aggregate as $row)
        {
            $labels[] = $row['stage'];
            $values[] = ($row['averageDays'] !== null) ? round((float) $row['averageDays'], 1) : 0;
        }

        if (empty($labels))
        {
            $labels = $this->getInterviewStages($recruitmentAnalytics);
            $values = array_fill(0, count($labels), 0);
        }

        return array(
            'title' => 'Average Days in Stage',
            'description' => '',
            'horizontal' => true,
            /* Read by js/recruitmentAnalyticsCharts.js: bold days, 1 decimal, on each bar. */
            'valueLabels' => true,
            'valueDecimals' => 1,
            'labels' => array_values($labels),
            'datasets' => array(array('label' => 'Average days', 'data' => array_values($values)))
        );
    }

    private function getInterviewStages($recruitmentAnalytics)
    {
        $stages = $recruitmentAnalytics->resolveExtraFieldOptions(
            RecruitmentAnalytics::INTERVIEW_STAGE_FIELD_NAME,
            DATA_ITEM_CANDIDATE
        );

        return is_array($stages) ? array_values($stages) : array();
    }

    private function buildFilterString($companyID, $jobOrderID)
    {
        $filters = array();

        $owner = isset($_GET['owner']) ? trim($_GET['owner']) : '';

        if ($owner !== '')
        {
            $filters[] = 'owner==' . rawurlencode($owner);
        }

        if ($companyID !== null)
        {
            $filters[] = 'company==' . rawurlencode($companyID);
        }

        if ($jobOrderID !== null)
        {
            $filters[] = 'jobOrder==' . rawurlencode($jobOrderID);
        }

        $careerLevel = isset($_GET['careerLevel']) ? trim($_GET['careerLevel']) : '';

        if ($careerLevel !== '')
        {
            $filters[] = 'careerLevel==' . rawurlencode($careerLevel);
        }

        $source = isset($_GET['source']) ? trim($_GET['source']) : '';

        if ($source !== '')
        {
            $filters[] = 'source==' . rawurlencode($source);
        }

        $status = isset($_GET['status']) ? trim($_GET['status']) : '';

        if ($status !== '')
        {
            $filters[] = 'status==' . rawurlencode($status);
        }

        $dateModifiedRange = $this->resolveDateModifiedRange();

        if ($dateModifiedRange !== null)
        {
            $filters[] = 'dateModified=d>' . rawurlencode($dateModifiedRange['start']);
            $filters[] = 'dateModified=d<' . rawurlencode($dateModifiedRange['end']);
        }

        $dateAvailableFrom = isset($_GET['dateAvailableFrom']) ? trim($_GET['dateAvailableFrom']) : '';

        if ($dateAvailableFrom !== '')
        {
            $filters[] = 'dateAvailable=d>' . rawurlencode($this->toMDY($dateAvailableFrom));
        }

        $dateAvailableTo = isset($_GET['dateAvailableTo']) ? trim($_GET['dateAvailableTo']) : '';

        if ($dateAvailableTo !== '')
        {
            $filters[] = 'dateAvailable=d<' . rawurlencode($this->toMDY($dateAvailableTo));
        }

        $dateModifiedFrom = isset($_GET['dateModifiedFrom']) ? trim($_GET['dateModifiedFrom']) : '';

        if ($dateModifiedFrom !== '')
        {
            $filters[] = 'dateModified=d>' . rawurlencode($this->toMDY($dateModifiedFrom));
        }

        $dateModifiedTo = isset($_GET['dateModifiedTo']) ? trim($_GET['dateModifiedTo']) : '';

        if ($dateModifiedTo !== '')
        {
            $filters[] = 'dateModified=d<' . rawurlencode($this->toMDY($dateModifiedTo));
        }

        return implode(',', $filters);
    }

    private function resolveDateModifiedRange()
    {
        $value = isset($_GET['dateRangeValue']) ? trim($_GET['dateRangeValue']) : '';

        if ($value === '')
        {
            return null;
        }

        if (preg_match('/^year:(\d{4})$/', $value, $m))
        {
            $year = (int) $m[1];

            return array(
                'start' => date('m-d-y', mktime(0, 0, 0, 1, 1, $year)),
                'end'   => date('m-d-y', mktime(0, 0, 0, 12, 31, $year))
            );
        }

        if (preg_match('/^quarter:(\d{4})-Q([1-4])$/', $value, $m))
        {
            $year = (int) $m[1];
            $quarter = (int) $m[2];
            $startMonth = (($quarter - 1) * 3) + 1;
            $endMonth = $startMonth + 2;
            $lastDay = (int) date('t', mktime(0, 0, 0, $endMonth, 1, $year));

            return array(
                'start' => date('m-d-y', mktime(0, 0, 0, $startMonth, 1, $year)),
                'end'   => date('m-d-y', mktime(0, 0, 0, $endMonth, $lastDay, $year))
            );
        }

        if (preg_match('/^month:(\d{4})-(\d{2})$/', $value, $m))
        {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $lastDay = (int) date('t', mktime(0, 0, 0, $month, 1, $year));

            return array(
                'start' => date('m-d-y', mktime(0, 0, 0, $month, 1, $year)),
                'end'   => date('m-d-y', mktime(0, 0, 0, $month, $lastDay, $year))
            );
        }

        return null;
    }

    private function toMDY($ymd)
    {
        $timestamp = strtotime($ymd);

        if ($timestamp === false)
        {
            return $ymd;
        }

        return date('m-d-y', $timestamp);
    }

    private function getSelectedFilterValues($companyID, $jobOrderID)
    {
        return array(
            'owner'             => isset($_GET['owner']) ? $_GET['owner'] : '',
            'companyID'         => $companyID,
            'jobOrderID'        => $jobOrderID,
            'careerLevel'       => isset($_GET['careerLevel']) ? $_GET['careerLevel'] : '',
            'source'            => isset($_GET['source']) ? $_GET['source'] : '',
            'status'            => isset($_GET['status']) ? $_GET['status'] : '',
            'dateRangeValue'    => isset($_GET['dateRangeValue']) ? $_GET['dateRangeValue'] : '',
            'dateAvailableFrom' => isset($_GET['dateAvailableFrom']) ? $_GET['dateAvailableFrom'] : '',
            'dateAvailableTo'   => isset($_GET['dateAvailableTo']) ? $_GET['dateAvailableTo'] : '',
            'dateModifiedFrom'  => isset($_GET['dateModifiedFrom']) ? $_GET['dateModifiedFrom'] : '',
            'dateModifiedTo'    => isset($_GET['dateModifiedTo']) ? $_GET['dateModifiedTo'] : ''
        );
    }
}

?>