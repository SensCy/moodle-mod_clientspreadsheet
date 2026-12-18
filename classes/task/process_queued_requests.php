<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
namespace mod_clientspreadsheet\task;
defined('MOODLE_INTERNAL') || die();
/** Recover durable requests interrupted before processing, without replaying history. */
class process_queued_requests extends \core\task\scheduled_task {
    public function get_name(): string {
        return get_string('processqueuedtask', 'clientspreadsheet');
    }
    public function execute(): void {
        global $DB;
        if (!\mod_clientspreadsheet\local\automation::enabled()) {
            return;
        }
        foreach (['addition' => 'clientspreadsheet_submission', 'removal' => 'clientspreadsheet_removal'] as $type => $table) {
            $requests = $DB->get_records($table, ['automationstatus' => 'queued'], 'id', '*', 0, 10);
            foreach ($requests as $request) {
                \mod_clientspreadsheet\local\automation::process($type, (int) $request->id);
            }
        }
    }
}
