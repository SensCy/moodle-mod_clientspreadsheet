<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/excellib.class.php');
$id = required_param('id', PARAM_INT);
$batchid = required_param('batch', PARAM_INT);
$cm = get_coursemodule_from_id('clientspreadsheet', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
require_login($course, true, $cm);
if (!is_siteadmin()) {
    throw new required_capability_exception(context_module::instance($cm->id), 'moodle/site:config', 'nopermissions', '');
}
$batch = $DB->get_record('clientspreadsheet_batch', ['id' => $batchid], '*', MUST_EXIST);
$rows = $DB->get_records('clientspreadsheet_phish', ['batchid' => $batchid], 'id');
$workbook = new MoodleExcelWorkbook('-');
$workbook->send('phishing-' . $batch->requesttype . '-' . $batchid . '.xlsx');
$sheet = $workbook->add_worksheet('Users');
foreach (\mod_clientspreadsheet\local\phishing_format::COLUMNS as $column => $label) {
    $sheet->write_string(0, $column, $label);
}
$rownum = 1;
foreach ($rows as $row) {
    $snapshot = json_decode($row->snapshot, true) ?: [];
    foreach (\mod_clientspreadsheet\local\phishing_format::values($snapshot) as $column => $value) {
        // Explicit strings prevent formula execution for names beginning with =, +, - or @.
        $sheet->write_string($rownum, $column, $value);
    }
    $rownum++;
}
$workbook->close();
exit;
