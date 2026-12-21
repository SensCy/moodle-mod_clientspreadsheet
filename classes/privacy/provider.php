<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace mod_clientspreadsheet\privacy;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy metadata provider for the Client spreadsheet activity.
 *
 * @package    mod_clientspreadsheet
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\provider {

    /**
     * Describes stored personal data.
     *
     * @param \core_privacy\local\metadata\collection $collection Metadata collection.
     * @return \core_privacy\local\metadata\collection
     */
    public static function get_metadata(\core_privacy\local\metadata\collection $collection): \core_privacy\local\metadata\collection {
        $collection->add_database_table('clientspreadsheet', [
            'notificationemail' => 'privacy:metadata:clientspreadsheet:notificationemail',
            'completedretentiondays' => 'privacy:metadata:clientspreadsheet:completedretentiondays',
        ], 'privacy:metadata:clientspreadsheet');

        $collection->add_database_table('clientspreadsheet_submission', [
            'clientspreadsheetid' => 'privacy:metadata:clientspreadsheet_submission:clientspreadsheetid',
            'cohortid' => 'privacy:metadata:clientspreadsheet_submission:cohortid',
            'userid' => 'privacy:metadata:clientspreadsheet_submission:userid',
            'filename' => 'privacy:metadata:clientspreadsheet_submission:filename',
            'filesize' => 'privacy:metadata:clientspreadsheet_submission:filesize',
            'mimetype' => 'privacy:metadata:clientspreadsheet_submission:mimetype',
            'status' => 'privacy:metadata:clientspreadsheet_submission:status',
            'validationmessage' => 'privacy:metadata:clientspreadsheet_submission:validationmessage',
            'requesteditems' => 'privacy:metadata:clientspreadsheet_submission:requesteditems',
            'reviewerid' => 'privacy:metadata:clientspreadsheet_submission:reviewerid',
            'timecreated' => 'privacy:metadata:clientspreadsheet_submission:timecreated',
            'timereviewed' => 'privacy:metadata:clientspreadsheet_submission:timereviewed',
        ], 'privacy:metadata:clientspreadsheet_submission');

        $collection->add_database_table('clientspreadsheet_removal', [
            'clientspreadsheetid' => 'privacy:metadata:clientspreadsheet_removal:clientspreadsheetid',
            'userid' => 'privacy:metadata:clientspreadsheet_removal:userid',
            'targetuserid' => 'privacy:metadata:clientspreadsheet_removal:targetuserid',
            'cohortid' => 'privacy:metadata:clientspreadsheet_removal:cohortid',
            'status' => 'privacy:metadata:clientspreadsheet_removal:status',
            'reviewerid' => 'privacy:metadata:clientspreadsheet_removal:reviewerid',
            'timecreated' => 'privacy:metadata:clientspreadsheet_removal:timecreated',
            'timereviewed' => 'privacy:metadata:clientspreadsheet_removal:timereviewed',
        ], 'privacy:metadata:clientspreadsheet_removal');

        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');

        foreach (['clientspreadsheet_submission', 'clientspreadsheet_removal'] as $table) {
            $collection->add_database_table($table, [
                'automationstatus' => 'privacy:metadata:automation',
                'automationerror' => 'privacy:metadata:automation',
                'automationresult' => 'privacy:metadata:automation',
            ], 'privacy:metadata:automation');
        }
        $collection->add_database_table('clientspreadsheet_phish', [
            'snapshot' => 'privacy:metadata:phishing:snapshot',
            'requestedby' => 'privacy:metadata:phishing:requestedby',
            'targetuserid' => 'privacy:metadata:phishing:targetuserid',
        ], 'privacy:metadata:phishing');
        $collection->add_database_table('clientspreadsheet_batch', [
            'completedby' => 'privacy:metadata:phishing:requestedby',
        ], 'privacy:metadata:phishing');

        return $collection;
    }
}
