<?php
/*
 * OpenCATS
 *
 * Portions Copyright (C) 2005-2007 Cognizo Technologies, Inc.
 * Originally released as part of CATS Standard Edition under the
 * CATS Public License 1.1a.
 *
 * See LICENSE.md.
 */

include_once(LEGACY_ROOT . '/lib/History.php');
include_once(LEGACY_ROOT . '/lib/JobOrderStatuses.php');

/**
 *	Pipelines Library
 *	@package    CATS
 *	@subpackage Library
 */
class Pipelines
{
    private $_db;
    public function __construct()
    {
        $this->_db = DatabaseConnection::getInstance();
    }


    /**
     * Adds a candidate to the pipeline for a job order.
     *
     * @param integer job order ID
     * @param integer candidate ID
     * @return true on success; false otherwise.
     */
    public function add($candidateID, $jobOrderID, $userID = 0)
    {
        $sql = sprintf(
            "SELECT
                COUNT(candidate_id) AS candidateIDCount
            FROM
                candidate_joborder
            WHERE
                candidate_id = %s
            AND
                joborder_id = %s",
            $this->_db->makeQueryInteger($candidateID),
            $this->_db->makeQueryInteger($jobOrderID)
        );
        $rs = $this->_db->getAssoc($sql);

        if (empty($rs))
        {
            return false;
        }

        $count = $rs['candidateIDCount'];
        if ($count > 0)
        {
            /* Candidate already exists in the pipeline. */
            return false;
        }

        $extraFields = '';
        $extraValues = '';

        if (!eval(Hooks::get('PIPELINES_ADD_SQL'))) return;

        $sql = sprintf(
            "INSERT INTO candidate_joborder (
                joborder_id,
                candidate_id,
                status,
                added_by,
                date_created,
                date_modified%s
            )
            VALUES (
                %s,
                %s,
                100,
                %s,
                NOW(),
                NOW()%s
            )",
            $extraFields,
            $this->_db->makeQueryInteger($jobOrderID),
            $this->_db->makeQueryInteger($candidateID),
            $this->_db->makeQueryInteger($userID),
            $extraValues
        );

        $queryResult = $this->_db->query($sql);
        if (!$queryResult)
        {
            return false;
        }

        return true;
    }

    /**
     * Removes a candidate from the pipeline for a job order.
     *
     * @param integer candidate ID
     * @param integer job order ID
     * @return void
     */
    public function remove($candidateID, $jobOrderID)
    {
        $sql = sprintf(
            "DELETE FROM
                candidate_joborder
            WHERE
                joborder_id = %s
            AND
                candidate_id = %s",
            $this->_db->makeQueryInteger($jobOrderID),
            $this->_db->makeQueryInteger($candidateID)
        );
        $this->_db->query($sql);

        $sql = sprintf(
            "DELETE FROM
                candidate_joborder_status_history
            WHERE
                joborder_id = %s
            AND
                candidate_id = %s",
            $this->_db->makeQueryInteger($jobOrderID),
            $this->_db->makeQueryInteger($candidateID)
        );
        $this->_db->query($sql);

        $history = new History();
        $history->storeHistoryData(
            DATA_ITEM_CANDIDATE,
            $candidateID,
            'PIPELINE',
            $jobOrderID,
            '(DELETE)',
            '(USER) deleted candidate from pipeline for job order ' . $jobOrderID . '.'
        );
        $history->storeHistoryData(
            DATA_ITEM_JOBORDER,
            $jobOrderID,
            'PIPELINE',
            $candidateID,
            '(DELETE)',
            '(USER) deleted job order from pipeline for candidate ' . $candidateID . '.'
        );
    }

    /**
     * Returns a single pipeline row.
     *
     * @param integer candidate ID
     * @param integer job order ID
     * @return array pipeline data
     */
    public function get($candidateID, $jobOrderID)
    {
        $sql = sprintf(
            "SELECT
                candidate_joborder.candidate_joborder_id as candidateJobOrderID,
                company.company_id AS companyID,
                company.name AS companyName,
                joborder.joborder_id AS jobOrderID,
                joborder.title AS title,
                joborder.type AS type,
                joborder.duration AS duration,
                joborder.rate_max AS maxRate,
                joborder.status AS jobOrderStatus,
                joborder.salary AS salary,
                joborder.is_hot AS isHot,
                joborder.openings AS openings,
                joborder.openings_available AS openingsAvailable,
                DATE_FORMAT(
                    joborder.start_date, '%%m-%%d-%%y'
                ) AS start_date,
                DATE_FORMAT(
                    joborder.date_created, '%%m-%%d-%%y'
                ) AS dateCreated,
                candidate.candidate_id AS candidateID,
                candidate.email1 AS candidateEmail,
                candidate_joborder_status.candidate_joborder_status_id AS statusID,
                candidate_joborder_status.short_description AS status,
                owner_user.first_name AS ownerFirstName,
                owner_user.last_name AS ownerLastName
            FROM
                candidate_joborder
            LEFT JOIN candidate
                ON candidate_joborder.candidate_id = candidate.candidate_id
            LEFT JOIN joborder
                ON candidate_joborder.joborder_id = joborder.joborder_id
            LEFT JOIN company
                ON company.company_id = joborder.company_id
            LEFT JOIN user AS owner_user
                ON joborder.owner = owner_user.user_id
            LEFT JOIN candidate_joborder_status
                ON candidate_joborder.status = candidate_joborder_status.candidate_joborder_status_id
            WHERE
                candidate.candidate_id = %s
            AND
                joborder.joborder_id = %s
",
            $this->_db->makeQueryInteger($candidateID),
            $this->_db->makeQueryInteger($jobOrderID)
        );

        return $this->_db->getAssoc($sql);
    }

    /**
     * Returns a pipeline entry's candidate-joborder ID from the specified
     * candidate ID and job order ID; -1 if not found.
     *
     * @param integer candidate ID
     * @param integer job order ID
     * @return integer candidate-joborder ID or -1 if not found
     */
    public function getCandidateJobOrderID($candidateID, $jobOrderID)
    {
        $sql = sprintf(
            "SELECT
                candidate_joborder_id AS candidateJobOrderID
            FROM
                candidate_joborder
            WHERE
                candidate_id = %s
            AND
                joborder_id = %s",
            $this->_db->makeQueryInteger($candidateID),
            $this->_db->makeQueryInteger($jobOrderID)
        );
        $rs = $this->_db->getAssoc($sql);

        if (empty($rs))
        {
            return -1;
        }

        return (int) $rs['candidateJobOrderID'];
    }

    // FIXME: Document me.
    public function setStatus($candidateID, $jobOrderID, $statusID,
                              $emailAddress, $emailText)
    {
        /* Get existing status. */
        $sql = sprintf(
            "SELECT
                status AS oldStatusID,
                candidate_joborder_id AS candidateJobOrderID
            FROM
                candidate_joborder
            WHERE
                joborder_id = %s
            AND
                candidate_id = %s",
            $this->_db->makeQueryInteger($jobOrderID),
            $this->_db->makeQueryInteger($candidateID)
        );
        $rs = $this->_db->getAssoc($sql);

        if (empty($rs))
        {
            return;
        }

        $candidateJobOrderID = $rs['candidateJobOrderID'];
        $oldStatusID         = $rs['oldStatusID'];

        if ($oldStatusID == $statusID)
        {
            /* No need to update the database and scew the history if there is
             * no actual change.
             */
            return;
        }

        /* Change status. */
        $sql = sprintf(
            "UPDATE
                candidate_joborder
            SET
                status        = %s,
                date_modified = NOW()
            WHERE
                candidate_joborder_id = %s",
            $this->_db->makeQueryInteger($statusID),
            $this->_db->makeQueryInteger($candidateJobOrderID)
        );
        $this->_db->query($sql);

        /* Add history. */
        $historyID = $this->addStatusHistory(
            $candidateID, $jobOrderID, $statusID, $oldStatusID
        );

        /* Add auditing history. */
        $historyDescription = '(USER) changed pipeline status of candidate '
            . $candidateID . ' for job order ' . $jobOrderID . '.';
        $history = new History();
        $history->storeHistoryData(
            DATA_ITEM_PIPELINE,
            $candidateJobOrderID,
            'PIPELINE',
            $oldStatusID,
            $statusID,
            $historyDescription
        );

        if (!empty($emailAddress))
        {
            /* Send e-mail notification. */
            //FIXME: Make subject configurable.
            $mailer = new Mailer();
            $mailerStatus = $mailer->sendToOne(
                array($emailAddress, ''),
                CANDIDATE_STATUSCHANGE_SUBJECT,
                $emailText,
                true
            );
        }
    }

    // FIXME: Document me.
    public function getStatuses()
    {
        $sql =
            "SELECT
                candidate_joborder_status_id AS statusID,
                short_description AS status,
                can_be_scheduled AS canBeScheduled,
                triggers_email AS triggersEmail
            FROM
                candidate_joborder_status
            WHERE
                is_enabled = 1
            ORDER BY
                candidate_joborder_status_id ASC";

        return $this->_db->getAllAssoc($sql);
    }

    // FIXME: Document me.
    // Throws out No Status.
    public function getStatusesForPicking()
    {
        $sql =
            "SELECT
                candidate_joborder_status_id AS statusID,
                short_description AS status,
                can_be_scheduled AS canBeScheduled,
                triggers_email AS triggersEmail
            FROM
                candidate_joborder_status
            WHERE
                is_enabled = 1
            AND
                candidate_joborder_status_id != 0
            ORDER BY
                candidate_joborder_status_id ASC";

        return $this->_db->getAllAssoc($sql);
    }

    // FIXME: Document me.
    public function addStatusHistory($candidateID, $jobOrderID, $statusToID,
                                     $statusFromID)
    {
        $sql = sprintf(
            "INSERT INTO candidate_joborder_status_history (
                joborder_id,
                candidate_id,
                date,
                status_to,
                status_from
            )
            VALUES (
                %s,
                %s,
                NOW(),
                %s,
                %s
            )",
            $this->_db->makeQueryInteger($jobOrderID),
            $this->_db->makeQueryInteger($candidateID),
            $this->_db->makeQueryInteger($statusToID),
            $this->_db->makeQueryInteger($statusFromID)
        );

        $queryResult = $this->_db->query($sql);
        if (!$queryResult)
        {
            return -1;
        }

        return $this->_db->getLastInsertID();
    }

    /**
     * Returns a candidate's pipeline.
     *
     * @param integer candidate ID
     * @return array pipeline data
     */
    public function getCandidatePipeline($candidateID)
    {
        $sql = sprintf(
            "SELECT
                company.company_id AS companyID,
                company.name AS companyName,
                joborder.joborder_id AS jobOrderID,
                joborder.title AS title,
                joborder.type AS type,
                joborder.duration AS duration,
                joborder.rate_max AS maxRate,
                joborder.status AS jobOrderStatus,
                joborder.salary AS salary,
                joborder.is_hot AS isHot,
                joborder.client_job_id AS clientJobID,
                DATE_FORMAT(
                    joborder.start_date, '%%m-%%d-%%y'
                ) AS start_date,
                DATE_FORMAT(
                    joborder.date_created, '%%m-%%d-%%y'
                ) AS dateCreated,
                candidate.candidate_id AS candidateID,
                candidate.email1 AS candidateEmail,
                candidate_joborder_status.candidate_joborder_status_id AS statusID,
                candidate_joborder_status.short_description AS status,
                candidate_joborder.candidate_joborder_id AS candidateJobOrderID,
                candidate_joborder.rating_value AS ratingValue,
                owner_user.first_name AS ownerFirstName,
                owner_user.last_name AS ownerLastName,
                added_user.first_name AS addedByFirstName,
                added_user.last_name AS addedByLastName
            FROM
                candidate_joborder
            INNER JOIN candidate
                ON candidate_joborder.candidate_id = candidate.candidate_id
            INNER JOIN joborder
                ON candidate_joborder.joborder_id = joborder.joborder_id
            INNER JOIN company
                ON company.company_id = joborder.company_id
            LEFT JOIN user AS owner_user
                ON joborder.owner = owner_user.user_id
            LEFT JOIN user AS added_user
                ON candidate_joborder.added_by = added_user.user_id
            INNER JOIN candidate_joborder_status
                ON candidate_joborder.status = candidate_joborder_status.candidate_joborder_status_id
            WHERE
                candidate.candidate_id = %s",
            $this->_db->makeQueryInteger($candidateID)
        );

        return $this->_db->getAllAssoc($sql);
    }

    /**
     * Returns a candidate's non-closed pipeline.
     *
     * @param integer candidate ID
     * @return array pipeline data
     */
    public function getNonClosedCandidatePipeline($candidateID)
    {
        $sql = sprintf(
            "SELECT
                company.company_id AS companyID,
                company.name AS companyName,
                joborder.joborder_id AS jobOrderID,
                joborder.title AS title,
                joborder.type AS type,
                joborder.duration AS duration,
                joborder.rate_max AS maxRate,
                joborder.status AS jobOrderStatus,
                joborder.salary AS salary,
                joborder.is_hot AS isHot,
                joborder.client_job_id AS clientJobID,
                DATE_FORMAT(
                    joborder.start_date, '%%m-%%d-%%y'
                ) AS start_date,
                DATE_FORMAT(
                    joborder.date_created, '%%m-%%d-%%y'
                ) AS dateCreated,
                candidate.candidate_id AS candidateID,
                candidate.email1 AS candidateEmail,
                candidate_joborder_status.candidate_joborder_status_id AS statusID,
                candidate_joborder_status.short_description AS status,
                candidate_joborder.candidate_joborder_id AS candidateJobOrderID,
                candidate_joborder.rating_value AS ratingValue,
                owner_user.first_name AS ownerFirstName,
                owner_user.last_name AS ownerLastName,
                added_user.first_name AS addedByFirstName,
                added_user.last_name AS addedByLastName
            FROM
                candidate_joborder
            INNER JOIN candidate
                ON candidate_joborder.candidate_id = candidate.candidate_id
            INNER JOIN joborder
                ON candidate_joborder.joborder_id = joborder.joborder_id
            INNER JOIN company
                ON company.company_id = joborder.company_id
            LEFT JOIN user AS owner_user
                ON joborder.owner = owner_user.user_id
            LEFT JOIN user AS added_user
                ON candidate_joborder.added_by = added_user.user_id
            INNER JOIN candidate_joborder_status
                ON candidate_joborder.status = candidate_joborder_status.candidate_joborder_status_id
            WHERE
                candidate.candidate_id = %s
            AND
                joborder.status NOT IN %s",
            $this->_db->makeQueryInteger($candidateID),
            JobOrderStatuses::getClosedStatusSQL()
        );

        return $this->_db->getAllAssoc($sql);
    }

    /**
     * Returns a job order's pipeline.
     *
     * @param integer job order ID
     * @return array pipeline data
     */
    public function getJobOrderPipeline($jobOrderID, $orderBy = '')
    {
        /* FIXME: CONCAT() stuff is a very ugly hack, but I don't think there
         * is a way to return multiple values from a subquery.
         */
        $sql = sprintf(
            "SELECT
                IF(attachment_id, 1, 0) AS attachmentPresent,
                IF(old_candidate_id, 1, 0) AS isDuplicateCandidate,
                candidate.candidate_id AS candidateID,
                candidate.first_name AS firstName,
                candidate.is_admin_hidden AS isAdminHidden,
                candidate.last_name AS lastName,
                candidate.state As state,
                candidate.city AS city,
                candidate.zip AS zip,
                candidate.address AS address,
                candidate.email1 AS candidateEmail,
                candidate.email2 AS candidateEmail2,
                candidate.phone_home AS phoneHome,
                candidate.phone_cell AS phoneCell,
                candidate.phone_work AS phoneWork,
                candidate.key_skills AS keySkills,
                candidate.current_employer AS currentEmployer,
                candidate.current_pay AS currentPay,
                candidate.desired_pay AS desiredPay,
                candidate.can_relocate AS canRelocate,
                candidate.source AS source,
                candidate.web_site AS webSite,
                candidate.notes AS notes,
                DATE_FORMAT(candidate.date_available, '%%m-%%d-%%y') AS dateAvailable,
                DATE_FORMAT(candidate.date_modified, '%%m-%%d-%%y') AS dateModified,
                DATE_FORMAT(candidate.date_created, '%%m-%%d-%%y') AS candidateDateCreated,
                candidate_joborder.status AS jobOrderStatus,
                candidate.is_hot AS isHotCandidate,
                DATE_FORMAT(
                    candidate_joborder.date_created, '%%m-%%d-%%y'
                ) AS dateCreated,
                UNIX_TIMESTAMP(candidate_joborder.date_created) AS dateCreatedInt,
                candidate_joborder_status.short_description AS status,
                candidate_joborder.candidate_joborder_id AS candidateJobOrderID,
                candidate_joborder.rating_value AS ratingValue,
                owner_user.first_name AS ownerFirstName,
                owner_user.last_name AS ownerLastName,
                (
                    SELECT
                        CONCAT(
                            '<strong>',
                            DATE_FORMAT(activity.date_occurred, '%%m-%%d-%%y'),
                            ' (',
                            entered_by_user.first_name,
                            ' ',
                            entered_by_user.last_name,
                            '):</strong> ',
                            IF(
                                ISNULL(activity.notes) OR activity.notes = '',
                                '(No Notes)',
                                activity.notes
                            )
                        )
                    FROM
                        activity
                    LEFT JOIN activity_type
                        ON activity.type = activity_type.activity_type_id
                    LEFT JOIN user AS entered_by_user
                        ON activity.entered_by = entered_by_user.user_id
                    WHERE
                        activity.data_item_id = candidate.candidate_id
                    AND
                        activity.data_item_type = %s
                    AND
                        activity.joborder_id = %s
                    ORDER BY
                        activity.date_occurred DESC
                    LIMIT 1
                ) AS lastActivity,
                IF((
                    SELECT
                        COUNT(*)
                    FROM
                        candidate_joborder_status_history
                    WHERE
                        joborder_id = %s
                    AND
                        candidate_id = candidate.candidate_id
                    AND
                        status_to = %s
                ) >= 1, 1, 0) AS submitted,
                added_user.first_name AS addedByFirstName,
                added_user.last_name AS addedByLastName
            FROM
                candidate_joborder
            LEFT JOIN candidate
                ON candidate_joborder.candidate_id = candidate.candidate_id
            LEFT JOIN user AS owner_user
                ON candidate.owner = owner_user.user_id
            LEFT JOIN user AS added_user
                ON candidate_joborder.added_by = added_user.user_id
            LEFT JOIN attachment
                ON candidate.candidate_id = attachment.data_item_id
            LEFT JOIN candidate_joborder_status
                ON candidate_joborder.status = candidate_joborder_status.candidate_joborder_status_id
            LEFT JOIN candidate_duplicates
                ON candidate_duplicates.new_candidate_id = candidate.candidate_id
            WHERE
                candidate_joborder.joborder_id = %s
            GROUP BY
                candidate_joborder.candidate_id
            %s",
            DATA_ITEM_CANDIDATE,
            $this->_db->makeQueryInteger($jobOrderID),
            $this->_db->makeQueryInteger($jobOrderID),
            PIPELINE_STATUS_SUBMITTED,
            $this->_db->makeQueryInteger($jobOrderID),
            $orderBy
        );

        include_once(LEGACY_ROOT . '/lib/CandidateAuthorization.php');
        $visibleRows = array();
        foreach ($this->_db->getAllAssoc($sql) as $row)
        {
            if (!empty($row['candidateID']) && CandidateAuthorization::canAccessCandidateRecord($row))
            {
                $visibleRows[] = $row;
            }
        }

        return $visibleRows;
    }

    /**
     * Check both parent objects before accepting a pipeline row ID from a request.
     */
    public function canAccess($candidateJobOrderID)
    {
        if ($_SESSION['CATS']->getAccessLevel('candidates.show') < ACCESS_LEVEL_READ ||
            $_SESSION['CATS']->getAccessLevel('joborders.show') < ACCESS_LEVEL_READ)
        {
            return false;
        }

        include_once(LEGACY_ROOT . '/lib/CandidateAuthorization.php');
        $sql = sprintf(
            "SELECT
                candidate.candidate_id AS candidateID,
                candidate.is_admin_hidden AS isAdminHidden,
                joborder.is_admin_hidden AS isJobOrderAdminHidden
            FROM
                candidate_joborder
            INNER JOIN candidate
                ON candidate.candidate_id = candidate_joborder.candidate_id
            INNER JOIN joborder
                ON joborder.joborder_id = candidate_joborder.joborder_id
            WHERE
                candidate_joborder.candidate_joborder_id = %s",
            $this->_db->makeQueryInteger($candidateJobOrderID)
        );
        $record = $this->_db->getAssoc($sql);

        return CandidateAuthorization::canAccessCandidateRecord($record) &&
            ($record['isJobOrderAdminHidden'] != 1 ||
             $_SESSION['CATS']->getAccessLevel('joborders.hidden') >= ACCESS_LEVEL_SA);
    }

    // FIXME: Document me.
    public function updateRatingValue($candidateJobOrderID, $value)
    {
        $sql = sprintf(
            "UPDATE
                candidate_joborder
            SET
                rating_value = %s
            WHERE
                candidate_joborder.candidate_joborder_id = %s",
            $this->_db->makeQueryInteger($value),
            $this->_db->makeQueryInteger($candidateJobOrderID)
        );

        $queryResult = $this->_db->query($sql);
        if (!$queryResult)
        {
            return -1;
        }
    }

    // FIXME: Document me.
    public function getRatingValue($candidateJobOrderID)
    {
        $sql = sprintf(
            "SELECT
                rating_value AS ratingValue
            FROM
                candidate_joborder
            WHERE
                candidate_joborder_id = %s",
            $this->_db->makeQueryInteger($candidateJobOrderID)
        );
        $rs = $this->_db->getAssoc($sql);

        if (!isset($rs['ratingValue']) || empty($rs['ratingValue']))
        {
            return 0;
        }

        return $rs['ratingValue'];
    }

    //FIXME: Document me.
    public function getPipelineDetails($candidateJobOrderID)
    {
        if (!$this->canAccess($candidateJobOrderID))
        {
            return array();
        }

        $sql = sprintf(
            "SELECT
                candidate.first_name AS firstName,
                candidate.last_name AS lastName,
                candidate.email1 AS candidateEmail,
                candidate_joborder.status AS jobOrderStatus,
                activity.notes AS notes,
                DATE_FORMAT(
                    candidate_joborder.date_created, '%%m-%%d-%%y'
                ) AS dateCreated,
                candidate_joborder.candidate_joborder_id AS candidateJobOrderID,
                candidate_joborder.rating_value AS ratingValue,
                entered_by_user.first_name AS enteredByFirstName,
                entered_by_user.last_name AS enteredByLastName,
                DATE_FORMAT(activity.date_modified, '" . DateUtility::getMysqlDateTimeSecondsFormat() . "') AS dateModified
            FROM
                candidate_joborder
            LEFT JOIN candidate
                ON candidate_joborder.candidate_id = candidate.candidate_id
            INNER JOIN activity
                ON activity.joborder_id = candidate_joborder.joborder_id
            LEFT JOIN user AS entered_by_user
                ON entered_by_user.user_id = activity.entered_by
            WHERE
                candidate_joborder.candidate_joborder_id = %s
            AND
                activity.data_item_type = %s
            AND
                activity.data_item_id = candidate_joborder.candidate_id
            ",
            $this->_db->makeQueryInteger($candidateJobOrderID),
            DATA_ITEM_CANDIDATE
        );

        return $this->_db->getAllAssoc($sql);
    }

    public function getExtraFieldsForPipelineCandidates(array $candidateIDs)
    {
        if (empty($candidateIDs))
        {
            return array();
        }
        $safeIDs = implode(',', array_map('intval', $candidateIDs));
        $sql = sprintf(
            "SELECT
                data_item_id AS candidateID,
                field_name,
                value
            FROM
                extra_field
            WHERE
                data_item_type = %s
            AND
                data_item_id IN (%s)",
            DATA_ITEM_CANDIDATE,
            $safeIDs
        );
        $rs = $this->_db->getAllAssoc($sql);
        if (!$rs)
        {
            return array();
        }
        /* IBC: file each value under the field's name as set up in
         * Settings. The database matches names ignoring case and spaces at
         * the ends, so a value saved as "test date" or "Test Date " belongs
         * to "Test Date" - PHP array keys don't, so normalise them here. */
        $canonical = array();
        foreach ($this->getExtraFieldDefinitions() as $def)
        {
            $canonical[mb_strtolower(trim($def['field_name']))] = $def['field_name'];
        }
        $indexed = array();
        foreach ($rs as $row)
        {
            $key  = mb_strtolower(trim($row['field_name']));
            $name = isset($canonical[$key]) ? $canonical[$key] : $row['field_name'];
            /* A blank duplicate must not hide a real value. */
            if (isset($indexed[$row['candidateID']][$name]) && trim((string) $row['value']) === '')
            {
                continue;
            }
            $indexed[$row['candidateID']][$name] = $row['value'];
        }
        return $indexed;
    }
// public function getExtraFieldDefinitions()
// {
//     $sql = sprintf(
//         "SELECT field_name
//          FROM extra_field_settings
//          WHERE data_item_type = %s
//         DATA_ITEM_CANDIDATE,
//     );
//     $rs = $this->_db->getAllAssoc($sql);
//     return $rs ? $rs : array();
// }
public function getExtraFieldDefinitions()
{
    $sql = sprintf(
        "SELECT field_name, extra_field_type, extra_field_options, filter_type
         FROM extra_field_settings
         WHERE data_item_type = %s
         ",
        DATA_ITEM_CANDIDATE
    );
    $rs = $this->_db->getAllAssoc($sql);
    return $rs ? $rs : array();

}
/* Date-type columns get DateUtility-based chronological comparison
 * instead of the generic string comparison further down. 'dateAvailable'
 * added for the operational dashboard's Date Available filter — same
 * m-d-y-formatted-column treatment as dateCreated/dateModified.
 */
private function isDateColumn($col)
{
    return $col === 'dateCreated'
        || $col === 'candidateDateCreated'
        || $col === 'dateModified'
        || $col === 'dateAvailable'
        || $this->isExtraFieldDateColumn($col);
}

/* IBC: candidate extra fields set up as dates (Settings > extra fields:
 * date type, or the "date" filter type). Their values are always stored
 * as MM-DD-YY, whatever the user's date format - unlike the built-in date
 * columns above, which arrive already in the user's format. */
private $_extraFieldDateColumns = null;

/* IBC: an extra-field date as YYYY-MM-DD, or null if it isn't a date.
 * Month first (how extra fields are saved), any of - / . between the
 * parts, 2- or 4-digit year; YYYY-MM-DD is also accepted. Anything after
 * the date (a time) is ignored. */
private function extraFieldDateToISO($value)
{
    $value = trim((string) $value);
    if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $value, $m))
    {
        list(, $year, $month, $day) = $m;
    }
    else if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{2,4})\b/', $value, $m))
    {
        list(, $month, $day, $year) = $m;
        if (strlen($year) === 2)
        {
            $year = ((int) $year < 70 ? '20' : '19') . $year;
        }
    }
    else
    {
        return null;
    }
    if (!checkdate((int) $month, (int) $day, (int) $year))
    {
        return null;
    }
    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

/* IBC: true for a real YYYY-MM-DD date (not 0000-00-00 or a blank). */
private function isRealISODate($value)
{
    return is_string($value)
        && preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m)
        && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

private function isExtraFieldDateColumn($col)
{
    if ($this->_extraFieldDateColumns === null)
    {
        $this->_extraFieldDateColumns = array();
        foreach ($this->getExtraFieldDefinitions() as $def)
        {
            $filterTypes = array_map('trim', preg_split('/[|,]/', (string) $def['filter_type']));
            if ((int) $def['extra_field_type'] === EXTRA_FIELD_DATE || in_array('date', $filterTypes, true))
            {
                $this->_extraFieldDateColumns[$def['field_name']] = true;
            }
        }
    }
    return isset($this->_extraFieldDateColumns[$col]);
}
/**
 * Filters pipeline rows by a filter string ("column<op>value" tokens joined
 * by commas).
 *
 * IBC: filters on the same column are combined with OR (e.g. Interview
 * Stage is in Applied, Interview Stage is in First Interview); different
 * columns with AND, as before. "Is between" is one filter (=bt, value
 * "from~to"), so its two bounds stay together.
 */
public function filterPipelineRows($pipelinesRS, $filterString, $columnMap, $valuesAreLocaleFormatted = true)
{
    if ($filterString === '')
    {
        return $pipelinesRS;
    }

    $operators = array('=d>', '=d<', '=in', '=bt', '=~', '==', '=>', '=<', '=e');

    /* Group the conditions: filters on the same column share a group. */
    $groups = array();
    foreach (array_filter(explode(',', $filterString)) as $index => $filterItem)
    {
        /* The operator starts at the first "=" (column names have none). */
        $eqPos = strpos($filterItem, '=');
        if ($eqPos === false)
        {
            continue;
        }

        $op = null;
        foreach ($operators as $candidate)
        {
            if (substr($filterItem, $eqPos, strlen($candidate)) === $candidate)
            {
                $op = $candidate;
                break;
            }
        }
        if ($op === null)
        {
            continue;
        }

        $col = urldecode(substr($filterItem, 0, $eqPos));
        $val = strtolower(urldecode(substr($filterItem, $eqPos + strlen($op))));
        $col = isset($columnMap[$col]) ? $columnMap[$col] : $col;

        $groups[$col][] = array(
            'col'    => $col,
            'op'     => $op,
            'val'    => $val,
            'isDate' => $this->isDateColumn($col)
        );
    }

    /* A row stays if, in every group, at least one condition matches. */
    foreach ($groups as $conditions)
    {
        $pipelinesRS = array_values(array_filter($pipelinesRS, function($row) use ($conditions, $valuesAreLocaleFormatted) {
            foreach ($conditions as $condition)
            {
                if ($this->pipelineRowMatches($row, $condition['col'], $condition['op'],
                    $condition['val'], $condition['isDate'], $valuesAreLocaleFormatted))
                {
                    return true;
                }
            }
            return false;
        }));
    }

    return $pipelinesRS;
}

/**
 * One filter condition against one pipeline row (the original per-filter
 * test of filterPipelineRows(), plus IBC's "is between").
 */
private function pipelineRowMatches($row, $col, $op, $val, $isDateColumn, $valuesAreLocaleFormatted)
{
    /* IBC: "from~to" = at or after "from" AND at or before "to"; either
     * bound may be empty. Uses the same tests as the single bounds. */
    if ($op === '=bt')
    {
        $bounds = explode('~', $val, 2);
        $from = trim($bounds[0]);
        $to = isset($bounds[1]) ? trim($bounds[1]) : '';
        $isDateBound = $isDateColumn || $this->isDateColumn($col);
        $lowerOp = $isDateBound ? '=d>' : '=>';
        $upperOp = $isDateBound ? '=d<' : '=<';

        if ($from !== '' && !$this->pipelineRowMatches($row, $col, $lowerOp, $from, $isDateColumn, $valuesAreLocaleFormatted))
        {
            return false;
        }
        if ($to !== '' && !$this->pipelineRowMatches($row, $col, $upperOp, $to, $isDateColumn, $valuesAreLocaleFormatted))
        {
            return false;
        }
        return ($from !== '' || $to !== '');
    }

    $fieldValue = isset($row[$col]) ? $row[$col] : '';

    if ($isDateColumn)
    {
        if ($this->isExtraFieldDateColumn($col))
        {
            /* Stored month first, but not always the same way (07-02-26,
             * 07/02/26, 07-02-2026, 2026-07-02...). */
            $fieldValue = $this->extraFieldDateToISO($fieldValue);
            if ($fieldValue === null)
            {
                return false;
            }
        }
        else
        {
            $fieldDateFormat = $_SESSION['CATS']->isDateDMY() ? DATE_FORMAT_DDMMYY : DATE_FORMAT_MMDDYY;
            $fieldValue = DateUtility::convert('-', $fieldValue, $fieldDateFormat, DATE_FORMAT_YYYYMMDD);
        }
        /* IBC: a typed YYYY-MM-DD is accepted whatever the user's setting. */
        if (preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', trim($val)))
        {
            $valDateFormat = DATE_FORMAT_YYYYMMDD;
        }
        else
        {
            $valDateFormat = $valuesAreLocaleFormatted
                ? ($_SESSION['CATS']->isDateDMY() ? DATE_FORMAT_DDMMYY : DATE_FORMAT_MMDDYY)
                : DATE_FORMAT_MMDDYY;
        }
        $val = DateUtility::convert('-', trim($val), $valDateFormat, DATE_FORMAT_YYYYMMDD);
        /* IBC: a blank or unreadable date (convert() gives 0000-00-00)
         * matches nothing, instead of every row. */
        if (!$this->isRealISODate($fieldValue) || !$this->isRealISODate($val))
        {
            return false;
        }
        switch ($op) {
            case '==':  return $fieldValue == $val;
            case '=d>': return $fieldValue >= $val;
            case '=d<': return $fieldValue <= $val;
            default:    return true;
        }
    }

    if ($op === '=d>' || $op === '=d<')
    {
        if ($fieldValue === '' || $fieldValue === null) return false;
        $fieldDate = DateTime::createFromFormat('m-d-y', $fieldValue);
        /* IBC: also accept a typed YYYY-MM-DD. */
        $valDate   = preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', trim($val))
            ? DateTime::createFromFormat('Y-m-d', trim($val))
            : DateTime::createFromFormat('m-d-y', $val);
        /* IBC: an unreadable date matches nothing (it used to match every row). */
        if (!$fieldDate || !$valDate) return false;
        return $op === '=d>' ? $fieldDate >= $valDate : $fieldDate <= $valDate;
    }

    $fieldValue = strtolower($fieldValue);
    $val = strtolower($val);
    switch ($op) {
        case '=in':
        case '==': return $fieldValue == $val;
        case '=~': return strpos($fieldValue, $val) !== false;
        /* IBC: numbers compare as numbers, read the way MySQL reads them on
         * the candidates page: the leading number, or 0 if the value doesn't
         * start with one ("450 USD" = 450, "current $" = 0). A blank is not
         * greater or less than anything (use "is empty"). */
        case '=>':  if (trim((string) $fieldValue) === '') return false;
                    return (float) $fieldValue >= (float) $val;
        case '=<':  if (trim((string) $fieldValue) === '') return false;
                    return (float) $fieldValue <= (float) $val;
        case '=e': return $fieldValue === '' || $fieldValue === null;
        default:    return true;
    }
}
/* Just enough to fill a dropdown. getJobOrderPipeline() returns the same
       candidates with a dozen subqueries attached, which a <select> throws away. */
    public function getJobOrderCandidateList($jobOrderID)
    {
        $sql = sprintf(
            "SELECT
                candidate.candidate_id AS candidateID,
                candidate.first_name AS firstName,
                candidate.last_name AS lastName
            FROM
                candidate_joborder
            INNER JOIN candidate
                ON candidate_joborder.candidate_id = candidate.candidate_id
            WHERE
                candidate_joborder.joborder_id = %s
            ORDER BY
                candidate.last_name ASC, candidate.first_name ASC",
            $this->_db->makeQueryInteger($jobOrderID),
        );
        return $this->_db->getAllAssoc($sql);
    }
}

?>