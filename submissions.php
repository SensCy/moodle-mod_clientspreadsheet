<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
use mod_clientspreadsheet\local\automation;
use mod_clientspreadsheet\local\phishing_batches;
use mod_clientspreadsheet\local\spreadsheet_helper;
require(__DIR__ . '/../../config.php');
$id = required_param('id', PARAM_INT);
$cm = get_coursemodule_from_id('clientspreadsheet', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$instance = $DB->get_record('clientspreadsheet', ['id' => $cm->instance], '*', MUST_EXIST);
$context = context_module::instance($cm->id);
require_login($course, true, $cm);
if (!is_siteadmin()) {
    throw new required_capability_exception($context, 'moodle/site:config', 'nopermissions', '');
}
$url = new moodle_url('/mod/clientspreadsheet/submissions.php', ['id' => $id]);
$action = optional_param('action', '', PARAM_ALPHA);
if ($action !== '') {
    require_sesskey();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new moodle_exception('invalidaction');
    }
    if ($action === 'closebatch') {
        phishing_batches::complete(required_param('batch', PARAM_INT), required_param('rows', PARAM_INT));
    } else {
        $type = required_param('type', PARAM_ALPHA);
        if (!in_array($type, ['addition', 'removal'], true) || !in_array($action, ['retry', 'complete', 'resolve'], true)) {
            throw new moodle_exception('invalidaction');
        }
        $table = $type === 'addition' ? 'clientspreadsheet_submission' : 'clientspreadsheet_removal';
        $request = $DB->get_record($table, ['id' => required_param('request', PARAM_INT),
            'clientspreadsheetid' => $instance->id], '*', MUST_EXIST);
        if ($action === 'retry' && in_array($request->automationstatus, ['review', 'queued'], true)) {
            automation::process($type, (int) $request->id);
        } else if ($action === 'resolve' && $request->automationstatus === 'review') {
            automation::resolve_manually($type, (int) $request->id);
        } else if ($action === 'complete' && $request->automationstatus === 'legacy') {
            // Historical/manual requests are never retroactively provisioned.
            $type === 'addition' ? spreadsheet_helper::complete_submission($request) :
                spreadsheet_helper::complete_removal_request($request);
        } else {
            throw new moodle_exception('invalidaction');
        }
    }
    redirect($url);
}
spreadsheet_helper::cleanup_completed_submissions();
phishing_batches::cleanup();
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('viewuploadhistory', 'clientspreadsheet'));
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo html_writer::start_div('clientspreadsheet-console clientspreadsheet-admin-history');
echo $OUTPUT->heading(get_string('viewuploadhistory', 'clientspreadsheet'));
echo $OUTPUT->notification(get_string('historyhelp', 'clientspreadsheet'), 'info');
if (!automation::enabled()) {
    echo $OUTPUT->notification(get_string('automationdisabled', 'clientspreadsheet'), 'warning');
}
$pages = [];
foreach (['additionpage', 'removalpage', 'phishadditionpage', 'phishremovalpage'] as $parameter) {
    $pages[$parameter] = max(0, optional_param($parameter, 0, PARAM_INT));
}
$pagingurl = new moodle_url($url, $pages);
$button = static function(string $label, array $params) use ($OUTPUT, $url): string {
    return $OUTPUT->single_button(new moodle_url($url, $params + ['sesskey' => sesskey()]), $label, 'post');
};
foreach (['addition', 'removal'] as $type) {
    $table = $type === 'addition' ? 'clientspreadsheet_submission' : 'clientspreadsheet_removal';
    $parameter = $type . 'page';
    $total = $DB->count_records($table, ['clientspreadsheetid' => $instance->id]);
    $page = min($pages[$parameter], max(0, (int) ceil($total / 10) - 1));
    $records = $DB->get_records_sql('SELECT * FROM {' . $table . '}
        WHERE clientspreadsheetid = ? ORDER BY CASE WHEN status = ? THEN 1 ELSE 0 END, timecreated DESC, id DESC',
        [$instance->id, 'completed'], $page * 10, 10);
    echo html_writer::start_div('clientspreadsheet-panel clientspreadsheet-admin-panel');
    echo $OUTPUT->heading(get_string($type === 'addition' ? 'useradditions' : 'userremovals', 'clientspreadsheet'), 3);
    $grid = new html_table();
    $grid->attributes['class'] = 'generaltable clientspreadsheet-submissions';
    $grid->head = [get_string('submitted', 'clientspreadsheet'), get_string('requestedby', 'clientspreadsheet'),
        get_string('requestedusers', 'clientspreadsheet'), get_string('status', 'clientspreadsheet'), get_string('actions')];
    foreach ($records as $record) {
        $requester = $DB->get_record('user', ['id' => $record->userid]);
        $results = json_decode($record->automationresult ?? '', true) ?: [];
        if ($type === 'addition') {
            $details = spreadsheet_helper::render_requested_items(
                spreadsheet_helper::decode_requested_items($record->requesteditems ?? ''), $record->validationmessage ?? '');
        } else {
            $target = $DB->get_record('user', ['id' => $record->targetuserid]);
            $details = $target ? s(fullname($target)) . '<br>' . s($target->email) :
                s($results[0]['email'] ?? get_string('unknownuser', 'clientspreadsheet'));
        }
        $state = $record->automationstatus === 'legacy' ? get_string('status_' . $record->status, 'clientspreadsheet') :
            get_string('automation_' . $record->automationstatus, 'clientspreadsheet');
        if (!empty($record->automationerror)) {
            $state .= html_writer::div(s($record->automationerror), 'text-danger');
        }
        $actions = '';
        if ($type === 'addition') {
            $actions .= spreadsheet_helper::get_submission_download_link($context, $record);
        }
        if (in_array($record->automationstatus, ['review', 'queued'], true) && automation::enabled()) {
            $actions .= $button(get_string('retryautomation', 'clientspreadsheet'),
                ['action' => 'retry', 'type' => $type, 'request' => $record->id]);
        } else if ($record->automationstatus === 'legacy' && $record->status !== 'completed') {
            $actions .= $button(get_string('complete', 'clientspreadsheet'),
                ['action' => 'complete', 'type' => $type, 'request' => $record->id]);
        }
        if ($record->automationstatus === 'review') {
            $actions .= $button(get_string('resolvemanually', 'clientspreadsheet'),
                ['action' => 'resolve', 'type' => $type, 'request' => $record->id]);
        }
        $row = new html_table_row([userdate($record->timecreated), $requester ? s(fullname($requester)) : '-',
            $details, $state, $actions ?: '-']);
        if ($record->status === 'completed') {
            $row->attributes['class'] = 'clientspreadsheet-completed-row';
        }
        $grid->data[] = $row;
    }
    echo $records ? html_writer::table($grid) : html_writer::tag('p', get_string('nothingtodisplay'));
    echo $OUTPUT->paging_bar($total, $page, 10, $pagingurl, $parameter);
    echo html_writer::end_div();
}
foreach (['addition', 'removal'] as $type) {
    $parameter = 'phish' . $type . 'page';
    $total = $DB->count_records('clientspreadsheet_batch', ['requesttype' => $type]);
    $page = min($pages[$parameter], max(0, (int) ceil($total / 10) - 1));
    $batches = $DB->get_records_sql('SELECT * FROM {clientspreadsheet_batch} WHERE requesttype = ?
        ORDER BY CASE WHEN status = ? THEN 0 ELSE 1 END, id DESC', [$type, 'open'], $page * 10, 10);
    echo html_writer::start_div('clientspreadsheet-panel clientspreadsheet-admin-panel');
    echo $OUTPUT->heading(get_string('phishing_' . $type, 'clientspreadsheet'), 3);
    echo html_writer::tag('p', get_string('phishingbatchhelp', 'clientspreadsheet'));
    $grid = new html_table();
    $grid->attributes['class'] = 'generaltable clientspreadsheet-submissions';
    $grid->head = [get_string('batch', 'clientspreadsheet'), get_string('users'),
        get_string('status', 'clientspreadsheet'), get_string('actions')];
    foreach ($batches as $batch) {
        $rowcount = $DB->count_records('clientspreadsheet_phish', ['batchid' => $batch->id]);
        $download = html_writer::link(new moodle_url('/mod/clientspreadsheet/phishing_export.php',
            ['id' => $id, 'batch' => $batch->id]), get_string('downloadxlsx', 'clientspreadsheet'),
            ['class' => 'btn btn-secondary']);
        $state = get_string('batch_' . $batch->status, 'clientspreadsheet');
        if ($batch->status === 'completed') {
            $state .= '<br>' . userdate($batch->timecompleted) . '<br>' .
                get_string('removeafter', 'clientspreadsheet') . ': ' . userdate($batch->timecompleted + 30 * DAYSECS);
        } else {
            $download .= $button(get_string('completebatch', 'clientspreadsheet'),
                ['action' => 'closebatch', 'batch' => $batch->id, 'rows' => $rowcount]);
        }
        $row = new html_table_row(['#' . $batch->id . ' — ' . userdate($batch->timecreated), $rowcount, $state, $download]);
        if ($batch->status === 'completed') {
            $row->attributes['class'] = 'clientspreadsheet-completed-row';
        }
        $grid->data[] = $row;
    }
    echo $batches ? html_writer::table($grid) : html_writer::tag('p', get_string('nophishingwork', 'clientspreadsheet'));
    echo $OUTPUT->paging_bar($total, $page, 10, $pagingurl, $parameter);
    echo html_writer::end_div();
}
echo $OUTPUT->single_button(new moodle_url('/mod/clientspreadsheet/view.php', ['id' => $id]),
    get_string('backtoactivity', 'clientspreadsheet'), 'get');
echo html_writer::end_div();
echo $OUTPUT->footer();
