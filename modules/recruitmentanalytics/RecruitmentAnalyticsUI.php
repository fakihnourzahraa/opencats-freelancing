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
        $dates = $this->getDateFilters();

        $funnelChartHTML = Charts::render(
            'recruitment-funnel',
            $this->buildFunnelChart($recruitmentAnalytics, $filterString, $dates)
        );
        $timeInStageChartHTML = Charts::render(
            'time-in-stage',
            $this->buildTimeInStageChart($recruitmentAnalytics, $filterString, $dates)
        );

        $operationalMetrics = $recruitmentAnalytics->getOperationalMetrics($filterString, $dates);
        $applicationsByRole = $recruitmentAnalytics->getApplicationsByRole($filterString, $dates);
        $funnelEffectiveness = $recruitmentAnalytics->getFunnelEffectiveness($filterString, $dates);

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
        $this->_template->assign('selectedFilters', $this->getSelectedFilterValues($companyID, $jobOrderID, $dates));

        if (!eval(Hooks::get('RECRUITMENTANALYTICS_FUNNEL'))) return;

        $this->_template->display('./modules/recruitmentanalytics/Funnel.tpl');
    }

    /**
     * Candidates who moved into each stage during the period (a candidate
     * counts in every stage they moved into). Each bar also carries its
     * percentage of the previous stage (first stage = 100%), shown in the
     * tooltip and the values table.
     */
    private function buildFunnelChart($recruitmentAnalytics, $filterString, $dates)
    {
        $labels = array();
        $values = array();

        foreach ($recruitmentAnalytics->getRecruitmentFunnelData($filterString, $dates) as $row)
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
    private function buildTimeInStageChart($recruitmentAnalytics, $filterString, $dates)
    {
        $labels = array();
        $values = array();

        $timeInStageData = $recruitmentAnalytics->getTimeInStageData($filterString, $dates);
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

        $owner = $this->getTextParameter('owner');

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

        $careerLevel = $this->getTextParameter('careerLevel');

        if ($careerLevel !== '')
        {
            $filters[] = 'careerLevel==' . rawurlencode($careerLevel);
        }

        $source = $this->getTextParameter('source');

        if ($source !== '')
        {
            $filters[] = 'source==' . rawurlencode($source);
        }

        $status = $this->getTextParameter('status');

        if ($status !== '')
        {
            $filters[] = 'status==' . rawurlencode($status);
        }

        return implode(',', $filters);
    }

    /**
     * The date filters, as YYYY-MM-DD. HTML date inputs always send this
     * form, whatever date format the user has chosen in Settings, so no
     * conversion between display formats is needed. Anything that is not a
     * real date is ignored. A range typed backwards is swapped.
     *
     * dateFrom / dateTo        the reporting period
     * dateAvailableFrom / To   candidate Date Available
     */
    private function getDateFilters()
    {
        $read = function ($key) {
            $value = $this->getTextParameter($key);
            return RecruitmentAnalytics::isISODate($value) ? $value : null;
        };

        $dates = array(
            'periodFrom'    => $read('dateFrom'),
            'periodTo'      => $read('dateTo'),
            'availableFrom' => $read('dateAvailableFrom'),
            'availableTo'   => $read('dateAvailableTo')
        );

        foreach (array(array('periodFrom', 'periodTo'), array('availableFrom', 'availableTo')) as $pair)
        {
            if ($dates[$pair[0]] !== null && $dates[$pair[1]] !== null &&
                $dates[$pair[0]] > $dates[$pair[1]])
            {
                $from = $dates[$pair[0]];
                $dates[$pair[0]] = $dates[$pair[1]];
                $dates[$pair[1]] = $from;
            }
        }

        return $dates;
    }

    /**
     * A filter value from the URL as trimmed text. Anything that isn't a
     * plain string (e.g. ?owner[]=x) counts as not set.
     */
    private function getTextParameter($key)
    {
        return (isset($_GET[$key]) && is_string($_GET[$key])) ? trim($_GET[$key]) : '';
    }

    private function getSelectedFilterValues($companyID, $jobOrderID, $dates)
    {
        return array(
            'owner'             => $this->getTextParameter('owner'),
            'companyID'         => $companyID,
            'jobOrderID'        => $jobOrderID,
            'careerLevel'       => $this->getTextParameter('careerLevel'),
            'source'            => $this->getTextParameter('source'),
            'status'            => $this->getTextParameter('status'),
            'dateFrom'          => (string) $dates['periodFrom'],
            'dateTo'            => (string) $dates['periodTo'],
            'dateAvailableFrom' => (string) $dates['availableFrom'],
            'dateAvailableTo'   => (string) $dates['availableTo']
        );
    }
}

?>