<?php
/**
 * RecruitmentAnalytics.php
 * Added for IBC
 * Ported to the new OpenCATS: site_id removed (the core tables no longer have it).
 *
 * Dates: every date filter here is handled in ISO form. The page sends
 * YYYY-MM-DD (HTML date inputs always do, whatever the user's date
 * setting), and the database columns compared against it are DATETIME /
 * DATE, read back with DATE_FORMAT('%Y-%m-%d ...'). Nothing here depends
 * on the user's display date format, so a new date format setting needs
 * no change in this file.
 */

include_once(LEGACY_ROOT . '/lib/Pipelines.php');

class RecruitmentAnalytics
{
    private $_db;

    /* Keyed by the reporting period, since the hire events depend on it. */
    private $_hireEventRowsCache = array();

    const INTERVIEW_STAGE_FIELD_NAME = 'Interview Stage';
    const CAREER_LEVEL_FIELD_NAME = 'Career Level';


    const PIPELINE_STATUS_PLACED = 800;
    const PIPELINE_STATUS_CLIENT_DECLINED = 700;


    /* Columns the pipeline filter string may use. Date filters are not in
     * here on purpose: Pipelines::filterPipelineRows() reads dates in the
     * user's display format, so dates are filtered in this class instead
     * (see filterRows() and isInPeriod()). */
    private function getOperationalColumnMap()
    {
        return array(
            'owner'         => 'owner',
            'jobOrder'      => 'jobOrderID',
            'company'       => 'companyID',
            'careerLevel'   => 'careerLevel',
            'source'        => 'source',
            'status'        => 'status'
        );
    }

    public function __construct()
    {
        $this->_db = DatabaseConnection::getInstance();
    }

    /**
     * True for a real calendar date written as YYYY-MM-DD.
     */
    public static function isISODate($value)
    {
        if (!is_string($value) || $value === '')
        {
            return false;
        }

        $date = DateTime::createFromFormat('!Y-m-d', $value);

        return ($date !== false && $date->format('Y-m-d') === $value);
    }

    /**
     * Date filters, all optional, all YYYY-MM-DD:
     *   periodFrom / periodTo       the reporting period (Date From / Date To)
     *   availableFrom / availableTo candidate Date Available
     * Anything missing or not a valid date becomes null.
     */
    private function normalizeDates($dates)
    {
        $normalized = array();

        foreach (array('periodFrom', 'periodTo', 'availableFrom', 'availableTo') as $key)
        {
            $value = isset($dates[$key]) ? $dates[$key] : null;
            $normalized[$key] = self::isISODate($value) ? $value : null;
        }

        return $normalized;
    }

    private function hasPeriod($dates)
    {
        return ($dates['periodFrom'] !== null || $dates['periodTo'] !== null);
    }

    /**
     * SQL conditions limiting a DATETIME column to the reporting period.
     */
    private function getPeriodConditions($column, $dates)
    {
        $conditions = array();

        if ($dates['periodFrom'] !== null)
        {
            $conditions[] = sprintf(
                "%s >= %s",
                $column,
                $this->_db->makeQueryString($dates['periodFrom'] . ' 00:00:00')
            );
        }

        if ($dates['periodTo'] !== null)
        {
            $conditions[] = sprintf(
                "%s <= %s",
                $column,
                $this->_db->makeQueryString($dates['periodTo'] . ' 23:59:59')
            );
        }

        return $conditions;
    }

    /**
     * Whether a 'YYYY-MM-DD HH:MM:SS' value from the database falls in the
     * reporting period. Plain string comparison, which is exact for this
     * format and avoids any PHP / MySQL time zone difference.
     */
    private function isInPeriod($dateTime, $dates)
    {
        if (!$this->hasPeriod($dates))
        {
            return true;
        }

        if ($dateTime === null || $dateTime === '')
        {
            return false;
        }

        if ($dates['periodFrom'] !== null && $dateTime < $dates['periodFrom'] . ' 00:00:00')
        {
            return false;
        }

        if ($dates['periodTo'] !== null && $dateTime > $dates['periodTo'] . ' 23:59:59')
        {
            return false;
        }

        return true;
    }

    public function resolveExtraFieldOptions($fieldName, $dataItemType)
    {
        $sql = sprintf(
            "SELECT
                extra_field_options
             FROM
                extra_field_settings
             WHERE
                field_name = %s
             AND
                data_item_type = %s",
            $this->_db->makeQueryString($fieldName),
            $this->_db->makeQueryInteger($dataItemType)
        );

        $rs = $this->_db->getAssoc($sql);

        if (empty($rs['extra_field_options']))
        {
            return array();
        }

        $rawOptions = explode(',', $rs['extra_field_options']);
        $options = array();

        foreach ($rawOptions as $raw)
        {
            $decoded = urldecode(trim($raw));

            if ($decoded !== '')
            {
                $options[] = $decoded;
            }
        }

        return $options;
    }

    /**
     * Candidates per Interview Stage, counted from the stage moves in
     * extra_field_history: every move into a stage during the reporting
     * period adds the candidate to that stage. A candidate who went
     * Applied -> 1st Screening -> Interview 1 within the period counts
     * once in each of the three. A candidate who moved into the same stage
     * twice in the period (moved back and forward again) counts once there.
     *
     * Without a period, every recorded move counts.
     *
     * percentOfPrevious: this stage's count against the stage before it
     * (null for the first stage, or when the stage before it is 0).
     */
    public function getRecruitmentFunnelData($filterString = '', $dates = array())
    {
        $dates = $this->normalizeDates($dates);

        $stages = $this->resolveExtraFieldOptions(
            self::INTERVIEW_STAGE_FIELD_NAME,
            DATA_ITEM_CANDIDATE
        );

        if (empty($stages))
        {
            return array();
        }

        $candidateIDs = $this->getFilteredCandidateIDs($filterString, $dates);

        if ($candidateIDs !== null && empty($candidateIDs))
        {
            return array();
        }

        $where = array();

        $where[] = sprintf(
            "extra_field_history.the_field = %s",
            $this->_db->makeQueryString(self::INTERVIEW_STAGE_FIELD_NAME)
        );
        $where[] = sprintf(
            "extra_field_history.data_item_type = %s",
            $this->_db->makeQueryInteger(DATA_ITEM_CANDIDATE)
        );
        $where = array_merge(
            $where,
            $this->getPeriodConditions('extra_field_history.set_date', $dates)
        );

        if ($candidateIDs !== null)
        {
            $where[] = sprintf(
                "extra_field_history.data_item_id IN (%s)",
                implode(',', array_map('intval', $candidateIDs))
            );
        }

        $sql = sprintf(
            "SELECT
                extra_field_history.new_value AS stageValue,
                extra_field_history.data_item_id AS candidateID
             FROM
                extra_field_history
             INNER JOIN candidate
                ON candidate.candidate_id = extra_field_history.data_item_id
             WHERE
                %s
             GROUP BY
                extra_field_history.new_value,
                extra_field_history.data_item_id",
            implode(' AND ', $where)
        );

        $rs = $this->_db->getAllAssoc($sql);

        /* Stage values are decoded before counting, so an encoded and a
         * plain spelling of the same stage are not counted twice. */
        $candidatesByStage = array_fill_keys($stages, array());

        foreach ($rs as $row)
        {
            $value = urldecode(trim($row['stageValue']));

            if (isset($candidatesByStage[$value]))
            {
                $candidatesByStage[$value][(int) $row['candidateID']] = true;
            }
        }

        $result = array();
        $previousCount = null;

        foreach ($candidatesByStage as $stage => $candidates)
        {
            $count = count($candidates);

            $result[] = array(
                'stage'             => $stage,
                'count'             => $count,
                'percentOfPrevious' => ($previousCount !== null && $previousCount > 0)
                    ? round(($count / $previousCount) * 100, 1)
                    : null
            );

            $previousCount = $count;
        }

        return $result;
    }

    /**
     * Applies the pipeline filter string and the Date Available range.
     * Date Available is compared here in ISO form rather than through
     * filterPipelineRows(), which reads dates in the display format.
     */
    private function filterRows($rows, $filterString, $dates)
    {
        if ($filterString !== '')
        {
            $pipelines = new Pipelines();
            $rows = $pipelines->filterPipelineRows(
                $rows,
                $filterString,
                $this->getOperationalColumnMap(),
                false
            );
        }

        $from = $dates['availableFrom'];
        $to = $dates['availableTo'];

        if ($from !== null || $to !== null)
        {
            $rows = array_filter($rows, function ($row) use ($from, $to) {
                $available = $row['dateAvailableISO'];

                if ($available === null || $available === '')
                {
                    return false;
                }

                if ($from !== null && $available < $from)
                {
                    return false;
                }

                if ($to !== null && $available > $to)
                {
                    return false;
                }

                return true;
            });
        }

        return $rows;
    }

    /**
     * Candidate IDs matching the filters, or null when no filter (other
     * than the reporting period) is applied, meaning "every candidate".
     */
    private function getFilteredCandidateIDs($filterString, $dates)
    {
        if ($filterString === '' && $dates['availableFrom'] === null &&
            $dates['availableTo'] === null)
        {
            return null;
        }

        $filteredRows = $this->filterRows(
            $this->getHireEventRows($dates),
            $filterString,
            $dates
        );

        $candidateIDs = array();

        foreach ($filteredRows as $row)
        {
            $candidateIDs[(int) $row['candidateID']] = true;
        }

        return array_keys($candidateIDs);
    }

    /**
     * Average days per stage. With a reporting period, only stage stays
     * that started during the period are counted. A stay's length still
     * runs to when the candidate actually left the stage (or today if
     * they are still in it), even if that is after the period.
     */
    public function getTimeInStageData($filterString = '', $dates = array())
    {
        $dates = $this->normalizeDates($dates);

        $stages = $this->resolveExtraFieldOptions(
            self::INTERVIEW_STAGE_FIELD_NAME,
            DATA_ITEM_CANDIDATE
        );

        $candidateIDs = $this->getFilteredCandidateIDs($filterString, $dates);

        if ($candidateIDs !== null && empty($candidateIDs))
        {
            /* Filters applied and nothing matched - don't fall through to
             * an unfiltered query below. */
            return array(
                'aggregate'    => array(),
                'perCandidate' => array()
            );
        }

        $where = array();

        $where[] = sprintf(
            "extra_field_history.the_field = %s",
            $this->_db->makeQueryString(self::INTERVIEW_STAGE_FIELD_NAME)
        );
        $where[] = sprintf(
            "extra_field_history.data_item_type = %s",
            $this->_db->makeQueryInteger(DATA_ITEM_CANDIDATE)
        );
        if ($candidateIDs !== null)
        {
            $safeCandidateIDs = implode(',', array_map('intval', $candidateIDs));
            $where[] = sprintf("extra_field_history.data_item_id IN (%s)", $safeCandidateIDs);
        }

        /* Not limited to the period: a stay that starts in the period
         * needs the next change, which may come after it, to get its end. */
        $sql = sprintf(
            "SELECT
                extra_field_history.data_item_id AS candidateID,
                extra_field_history.previous_value AS previousValue,
                extra_field_history.new_value AS newValue,
                DATE_FORMAT(
                    extra_field_history.set_date, '%%Y-%%m-%%d %%H:%%i:%%s'
                ) AS setDate
             FROM
                extra_field_history
             WHERE
                %s
             ORDER BY
                extra_field_history.data_item_id ASC,
                extra_field_history.set_date ASC,
                extra_field_history.extra_field_history_id ASC",
            implode(' AND ', $where)
        );

        $rs = $this->_db->getAllAssoc($sql);

        $rowsByCandidate = array();

        foreach ($rs as $row)
        {
            $candidateID = (int) $row['candidateID'];

            if (!isset($rowsByCandidate[$candidateID]))
            {
                $rowsByCandidate[$candidateID] = array();
            }

            $rowsByCandidate[$candidateID][] = array(
                'previousValue' => urldecode(trim($row['previousValue'])),
                'newValue'      => urldecode(trim($row['newValue'])),
                'setDate'       => $row['setDate']
            );
        }

        $now = time();
        $perCandidate = array();
        $durationsByStage = array_fill_keys($stages, array());
        $openCountByStage = array_fill_keys($stages, 0);

        foreach ($rowsByCandidate as $candidateID => $rows)
        {
            $candidateStages = array();
            $rowCount = count($rows);

            for ($i = 0; $i < $rowCount; $i++)
            {
                $stage = $rows[$i]['newValue'];
                $enteredDate = $rows[$i]['setDate'];
                $isOpen = ($i === $rowCount - 1);

                if (!$this->isInPeriod($enteredDate, $dates))
                {
                    continue;
                }

                if ($isOpen)
                {
                    $exitedDate = null;
                    $days = round((($now - strtotime($enteredDate)) / 86400), 1);
                }
                else
                {
                    $exitedDate = $rows[$i + 1]['setDate'];
                    $days = round(((strtotime($exitedDate) - strtotime($enteredDate)) / 86400), 1);
                }

                $candidateStages[] = array(
                    'stage'       => $stage,
                    'enteredDate' => $enteredDate,
                    'exitedDate'  => $exitedDate,
                    'days'        => $days,
                    'isOpen'      => $isOpen
                );

                if (isset($durationsByStage[$stage]))
                {
                    if ($isOpen)
                    {
                        $openCountByStage[$stage]++;
                    }
                    else
                    {
                        $durationsByStage[$stage][] = $days;
                    }
                }
            }

            if (!empty($candidateStages))
            {
                $perCandidate[] = array(
                    'candidateID' => $candidateID,
                    'stages'      => $candidateStages
                );
            }
        }

        $aggregate = array();

        foreach ($stages as $stage)
        {
            $completedDurations = $durationsByStage[$stage];
            $averageDays = null;

            if (!empty($completedDurations))
            {
                $averageDays = round(array_sum($completedDurations) / count($completedDurations), 1);
            }

            $aggregate[] = array(
                'stage'            => $stage,
                'averageDays'      => $averageDays,
                'completedCount'   => count($completedDurations),
                'currentlyInStage' => $openCountByStage[$stage]
            );
        }

        return array(
            'aggregate'    => $aggregate,
            'perCandidate' => $perCandidate
        );
    }

    /**
     * One row per pipeline (candidate + job order). hireStatusToID /
     * hireDate hold the pipeline's last Placed or Client Declined status
     * change, taken from the status history, so offer results are based
     * on pipeline status. With a reporting period, only a change made
     * during the period counts.
     */
    private function getHireEventRows($dates)
    {
        $cacheKey = $dates['periodFrom'] . '|' . $dates['periodTo'];

        if (isset($this->_hireEventRowsCache[$cacheKey]))
        {
            return $this->_hireEventRowsCache[$cacheKey];
        }

        $hireConditions = array_merge(
            array(sprintf(
                "status_to IN (%s, %s)",
                $this->_db->makeQueryInteger(self::PIPELINE_STATUS_CLIENT_DECLINED),
                $this->_db->makeQueryInteger(self::PIPELINE_STATUS_PLACED)
            )),
            $this->getPeriodConditions('date', $dates)
        );
        $hireWhere = implode(' AND ', $hireConditions);

        $sql = sprintf(
            "SELECT
                candidate_joborder.candidate_id AS candidateID,
                candidate_joborder.joborder_id AS jobOrderID,
                joborder.title AS jobOrderTitle,
                joborder.company_id AS companyID,
                company.name AS companyName,
                UNIX_TIMESTAMP(candidate_joborder.date_created) AS dateCreatedInt,
                DATE_FORMAT(
                    candidate_joborder.date_created, '%%Y-%%m-%%d %%H:%%i:%%s'
                ) AS dateCreatedISO,
                CONCAT(
                    owner_user.first_name, ' ', owner_user.last_name
                ) AS owner,
                candidate.source AS source,
                candidate_joborder_status.short_description AS status,
                DATE_FORMAT(
                    candidate.date_available, '%%Y-%%m-%%d'
                ) AS dateAvailableISO,
                career_level.value AS careerLevel,
                hire_history.statusToID AS hireStatusToID,
                UNIX_TIMESTAMP(hire_history.hireDate) AS hireDateInt
             FROM
                candidate_joborder
             INNER JOIN candidate
                ON candidate.candidate_id = candidate_joborder.candidate_id
             LEFT JOIN joborder
                ON joborder.joborder_id = candidate_joborder.joborder_id
             LEFT JOIN company
                ON company.company_id = joborder.company_id
             LEFT JOIN user AS owner_user
                ON candidate.owner = owner_user.user_id
             LEFT JOIN candidate_joborder_status
                ON candidate_joborder.status = candidate_joborder_status.candidate_joborder_status_id
             LEFT JOIN extra_field AS career_level
                ON career_level.data_item_id = candidate.candidate_id
                AND career_level.field_name = %s
                AND career_level.data_item_type = %s
             LEFT JOIN (
                SELECT
                    h1.candidate_id,
                    h1.joborder_id,
                    h1.status_to AS statusToID,
                    h1.date AS hireDate
                FROM
                    candidate_joborder_status_history h1
                INNER JOIN (
                    SELECT
                        candidate_id,
                        joborder_id,
                        MAX(candidate_joborder_status_history_id) AS lastHistoryID
                    FROM
                        candidate_joborder_status_history
                    WHERE
                        %s
                    GROUP BY
                        candidate_id, joborder_id
                ) latest
                    ON latest.lastHistoryID = h1.candidate_joborder_status_history_id
             ) AS hire_history
                ON hire_history.candidate_id = candidate_joborder.candidate_id
                AND hire_history.joborder_id = candidate_joborder.joborder_id",
            $this->_db->makeQueryString(self::CAREER_LEVEL_FIELD_NAME),
            $this->_db->makeQueryInteger(DATA_ITEM_CANDIDATE),
            $hireWhere
        );

        $this->_hireEventRowsCache[$cacheKey] = $this->_db->getAllAssoc($sql);

        return $this->_hireEventRowsCache[$cacheKey];
    }

    /**
     * With a reporting period:
     *   Candidates       candidates added to a pipeline during the period
     *   Placed/declined  pipelines changed to Placed / Client Declined during
     *                    the period (time to hire and source of hire use the
     *                    same placements)
     */
    public function getOperationalMetrics($filterString = '', $dates = array())
    {
        $dates = $this->normalizeDates($dates);

        $filteredRows = $this->filterRows(
            $this->getHireEventRows($dates),
            $filterString,
            $dates
        );

        $candidateIDs = array();
        foreach ($filteredRows as $row)
        {
            if (isset($row['candidateID']) && $this->isInPeriod($row['dateCreatedISO'], $dates))
            {
                $candidateIDs[(int) $row['candidateID']] = true;
            }
        }
        $candidatesCount = count($candidateIDs);
        $hiredDurations = array();
        $placedCount = 0;
        $declinedCount = 0;
        $hiresBySource = array();

        foreach ($filteredRows as $row)
        {
            if ((int) $row['hireStatusToID'] === self::PIPELINE_STATUS_PLACED)
            {
                $placedCount++;

                if (!empty($row['hireDateInt']) && !empty($row['dateCreatedInt']))
                {
                    $days = round(
                        (($row['hireDateInt'] - $row['dateCreatedInt']) / 86400),
                        1
                    );
                    $hiredDurations[] = $days;
                }

                $source = ($row['source'] !== null && $row['source'] !== '')
                    ? $row['source']
                    : 'Unknown';

                if (!isset($hiresBySource[$source]))
                {
                    $hiresBySource[$source] = 0;
                }

                $hiresBySource[$source]++;
            }
            else if ((int) $row['hireStatusToID'] === self::PIPELINE_STATUS_CLIENT_DECLINED)
            {
                $declinedCount++;
            }
        }

        $averageDaysToHire = null;

        if (!empty($hiredDurations))
        {
            $averageDaysToHire = round(
                array_sum($hiredDurations) / count($hiredDurations),
                1
            );
        }

        $offerAcceptanceRate = null;
        $offerTotal = $placedCount + $declinedCount;

        if ($offerTotal > 0)
        {
            $offerAcceptanceRate = round(($placedCount / $offerTotal) * 100, 1);
        }

        $overallAcceptanceRate = null;

        if ($candidatesCount > 0)
        {
            $overallAcceptanceRate = round(($placedCount / $candidatesCount) * 100, 1);
        }

        $sourceOfHire = array();

        foreach ($hiresBySource as $source => $hiredCount)
        {
            $percentOfHires = ($placedCount > 0)
                ? round(($hiredCount / $placedCount) * 100, 1)
                : null;

            $sourceOfHire[] = array(
                'source'         => $source,
                'hiredCount'     => $hiredCount,
                'percentOfHires' => $percentOfHires
            );
        }

        return array(
            'candidatesCount'        => $candidatesCount,
            'timeToHire'             => array(
                'averageDays' => $averageDaysToHire,
                'hiredCount'  => count($hiredDurations)
            ),
            'overallAcceptanceRate'  => array(
                'rate'            => $overallAcceptanceRate,
                'placedCount'     => $placedCount,
                'candidatesCount' => $candidatesCount
            ),
            'offerAcceptanceRate'    => array(
                'rate'          => $offerAcceptanceRate,
                'placedCount'   => $placedCount,
                'declinedCount' => $declinedCount
            ),
            'sourceOfHire'           => $sourceOfHire
        );
    }


    /**
     * Applications per job order. With a reporting period, only
     * applications added to the job order during the period count.
     */
    public function getApplicationsByRole($filterString = '', $dates = array())
    {
        $dates = $this->normalizeDates($dates);

        $filteredRows = $this->filterRows(
            $this->getHireEventRows($dates),
            $filterString,
            $dates
        );

        $countsByRole = array();

        foreach ($filteredRows as $row)
        {
            if (!$this->isInPeriod($row['dateCreatedISO'], $dates))
            {
                continue;
            }

            $jobOrderID = (int) $row['jobOrderID'];
            $role = ($row['jobOrderTitle'] !== null && $row['jobOrderTitle'] !== '')
                ? $row['jobOrderTitle']
                : 'Unknown Role';

            if (!isset($countsByRole[$jobOrderID]))
            {
                $countsByRole[$jobOrderID] = array(
                    'jobOrderID' => $jobOrderID,
                    'role'       => $role,
                    'count'      => 0
                );
            }

            $countsByRole[$jobOrderID]['count']++;
        }

        $result = array_values($countsByRole);

        usort($result, function($a, $b) {
            return $b['count'] - $a['count'];
        });

        return $result;
    }

    /**
     * $companyID: the company currently applied as a filter (or null).
     * When set, the Role list only contains that company's job orders.
     * Every other list is still built from all rows.
     */
    public function getFilterOptions($companyID = null)
    {
        $rows = $this->getHireEventRows($this->normalizeDates(array()));

        $owners = array();
        $companies = array();
        $jobOrders = array();
        $allJobOrders = array();
        $sources = array();

        foreach ($rows as $row)
        {
            if (!empty($row['owner']) && trim($row['owner']) !== '')
            {
                $owners[$row['owner']] = true;
            }

            if (!empty($row['companyID']))
            {
                $companies[(int) $row['companyID']] = ($row['companyName'] !== null && $row['companyName'] !== '')
                    ? $row['companyName']
                    : 'Unknown Company';
            }

            if (!empty($row['jobOrderID']))
            {
                $title = ($row['jobOrderTitle'] !== null && $row['jobOrderTitle'] !== '')
                    ? $row['jobOrderTitle']
                    : 'Unknown Role';

                /* Every role with its company, so the page can rebuild the
                 * Role list as soon as Company changes. */
                $allJobOrders[(int) $row['jobOrderID']] = array(
                    'id'        => (int) $row['jobOrderID'],
                    'title'     => $title,
                    'companyID' => (int) $row['companyID']
                );

                if ($companyID === null || (int) $row['companyID'] === (int) $companyID)
                {
                    $jobOrders[(int) $row['jobOrderID']] = $title;
                }
            }

            if (!empty($row['source']))
            {
                $sources[$row['source']] = true;
            }
        }

        ksort($owners);
        asort($companies);
        asort($jobOrders);
        uasort($allJobOrders, function ($a, $b) {
            return strcasecmp($a['title'], $b['title']);
        });
        ksort($sources);

        $pipelines = new Pipelines();
        $statuses = $pipelines->getStatuses();

        $careerLevels = $this->resolveExtraFieldOptions(
            self::CAREER_LEVEL_FIELD_NAME,
            DATA_ITEM_CANDIDATE
        );

        return array(
            'owners'        => array_keys($owners),
            'companies'     => $companies,
            'jobOrders'     => $jobOrders,
            'allJobOrders'  => array_values($allJobOrders),
            'sources'       => array_keys($sources),
            'careerLevels'  => $careerLevels,
            'statuses'      => $statuses,
            'periods'       => $this->getPeriodOptions()
        );
    }

    /**
     * Year > quarter > month shortcuts for the Date From / Date To filter,
     * each with its first and last day as YYYY-MM-DD. They run from the
     * year of the oldest recorded pipeline, stage change or status change
     * up to the current month.
     */
    private function getPeriodOptions()
    {
        $sql = sprintf(
            "SELECT
                (SELECT YEAR(MIN(date_created)) FROM candidate_joborder) AS pipelineYear,
                (SELECT YEAR(MIN(set_date)) FROM extra_field_history WHERE the_field = %s) AS stageYear,
                (SELECT YEAR(MIN(date)) FROM candidate_joborder_status_history
                    WHERE date > '1000-01-01 00:00:00') AS statusYear",
            $this->_db->makeQueryString(self::INTERVIEW_STAGE_FIELD_NAME)
        );

        $rs = $this->_db->getAssoc($sql);

        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');
        $firstYear = $currentYear;

        foreach (array('pipelineYear', 'stageYear', 'statusYear') as $key)
        {
            if (!empty($rs[$key]) && (int) $rs[$key] > 1900 && (int) $rs[$key] < $firstYear)
            {
                $firstYear = (int) $rs[$key];
            }
        }

        $years = array();

        for ($year = $currentYear; $year >= $firstYear; $year--)
        {
            $lastMonth = ($year === $currentYear) ? $currentMonth : 12;
            $quarters = array();

            for ($quarter = 1; $quarter <= (int) ceil($lastMonth / 3); $quarter++)
            {
                $startMonth = (($quarter - 1) * 3) + 1;
                $months = array();

                for ($month = $startMonth; $month <= min($startMonth + 2, $lastMonth); $month++)
                {
                    $months[] = array(
                        'label' => date('F Y', mktime(0, 0, 0, $month, 1, $year)),
                        'from'  => sprintf('%04d-%02d-01', $year, $month),
                        'to'    => date('Y-m-t', mktime(0, 0, 0, $month, 1, $year))
                    );
                }

                $quarters[] = array(
                    'label'  => sprintf('Q%d %d', $quarter, $year),
                    'from'   => sprintf('%04d-%02d-01', $year, $startMonth),
                    'to'     => date('Y-m-t', mktime(0, 0, 0, $startMonth + 2, 1, $year)),
                    'months' => $months
                );
            }

            $years[] = array(
                'label'    => (string) $year,
                'from'     => sprintf('%04d-01-01', $year),
                'to'       => sprintf('%04d-12-31', $year),
                'quarters' => $quarters
            );
        }

        return $years;
    }

    public function getFunnelEffectiveness($filterString = '', $dates = array())
    {
        $funnel = $this->getRecruitmentFunnelData($filterString, $dates);
        $effectiveness = array();

        foreach ($funnel as $stageRow)
        {
            $effectiveness[] = array(
                'stage'          => $stageRow['stage'],
                'count'          => $stageRow['count'],
                'conversionRate' => $stageRow['percentOfPrevious']
            );
        }

        return $effectiveness;
    }
}

?>