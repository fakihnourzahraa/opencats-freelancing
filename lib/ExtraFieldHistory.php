<?php
/**
 * ExtraFieldHistory.php
 * Added for IBC
 */

class ExtraFieldHistory
{
    private $_db;
    private $_userID;

    public function __construct()
    {
        /* No session on some pages (e.g. the careers page); a user ID can
         * then be passed to storeFieldChange() instead. */
        $this->_userID = (isset($_SESSION['CATS']) && is_object($_SESSION['CATS']))
            ? $_SESSION['CATS']->getUserID()
            : null;
        $this->_db = DatabaseConnection::getInstance();
    }

    /**
     * Stores a single extra field value change.
     *
     * $enteredBy: user to record the change under. Defaults to the
     * logged-in user.
     */
    public function storeFieldChange($dataItemType, $dataItemID, $field,
        $previousValue, $newValue, $enteredBy = null)
    {
        if ($enteredBy === null)
        {
            $enteredBy = $this->_userID;
        }

        $description = sprintf(
            '(USER) changed field(s): %s.', $field
        );

        $sql = sprintf(
            "INSERT INTO extra_field_history (
                data_item_type,
                data_item_id,
                the_field,
                previous_value,
                new_value,
                description,
                set_date,
                entered_by
            ) VALUES (
                %s, %s, %s, %s, %s, %s, NOW(), %s
            )",
            $this->_db->makeQueryInteger($dataItemType),
            $this->_db->makeQueryInteger($dataItemID),
            $this->_db->makeQueryStringOrNULL($field),
            $this->_db->makeQueryStringOrNULL($previousValue),
            $this->_db->makeQueryStringOrNULL($newValue),
            $this->_db->makeQueryStringOrNULL($description),
            ($enteredBy === null) ? 'NULL' : $this->_db->makeQueryInteger($enteredBy)
        );

        return $this->_db->query($sql);
    }

    /**
     * Get all extra field history entries for a given data item and field,
     * oldest first.
     */
    public function getAllForField($dataItemType, $dataItemID, $field)
    {
        $sql = sprintf(
            "SELECT
                extra_field_history_id AS historyID,
                the_field AS theField,
                previous_value AS previousValue,
                new_value AS newValue,
                description AS description,
                set_date AS setDate,
                entered_by AS enteredByID
            FROM
                extra_field_history
            WHERE
                data_item_type = %s
            AND
                data_item_id = %s
            AND
                the_field = %s
            ORDER BY
                extra_field_history_id ASC",
            $this->_db->makeQueryInteger($dataItemType),
            $this->_db->makeQueryInteger($dataItemID),
            $this->_db->makeQueryString($field)
        );

        return $this->_db->getAllAssoc($sql);
    }
}

?>