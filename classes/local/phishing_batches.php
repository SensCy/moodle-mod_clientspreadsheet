<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
namespace mod_clientspreadsheet\local;
defined('MOODLE_INTERNAL') || die();

/** Append-only snapshots, serialized with account processing and batch completion. */
class phishing_batches {
    /** Caller must hold the provisioning lock and database transaction. */
    public static function append(string $type, \stdClass $request, int $userid, array $snapshot): void {
        global $DB;
        $source = ['requesttype' => $type, 'requestid' => $request->id, 'targetuserid' => $userid];
        if ($DB->record_exists('clientspreadsheet_phish', $source)) {
            return;
        }
        $batch = $DB->get_record('clientspreadsheet_batch', ['requesttype' => $type, 'status' => 'open']);
        if (!$batch) {
            $batch = (object) ['requesttype' => $type, 'status' => 'open', 'completedby' => 0,
                'timecreated' => time(), 'timecompleted' => 0];
            $batch->id = $DB->insert_record('clientspreadsheet_batch', $batch);
        }
        $DB->insert_record('clientspreadsheet_phish', (object) ($source + ['batchid' => $batch->id,
            'clientspreadsheetid' => $request->clientspreadsheetid, 'requestedby' => $request->userid,
            'snapshot' => json_encode($snapshot), 'timecreated' => time()]));
    }

    /** Close exactly the batch shown to the administrator, guarding concurrent new arrivals. */
    public static function complete(int $id, int $expectedrows): void {
        global $DB, $USER;
        $lock = \core\lock\lock_config::get_lock_factory('mod_clientspreadsheet')->get_lock('provisioning', 30);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            $batch = $DB->get_record('clientspreadsheet_batch', ['id' => $id], '*', MUST_EXIST);
            if ($batch->status === 'open') {
                if ($DB->count_records('clientspreadsheet_phish', ['batchid' => $id]) !== $expectedrows) {
                    throw new \moodle_exception('batchchanged', 'clientspreadsheet');
                }
                $DB->update_record('clientspreadsheet_batch', (object) ['id' => $id, 'status' => 'completed',
                    'completedby' => $USER->id, 'timecompleted' => time()]);
            }
            $transaction->allow_commit();
        } catch (\Throwable $error) {
            if (isset($transaction) && !$transaction->is_disposed()) {
                $transaction->rollback($error);
            }
            throw $error;
        } finally {
            $lock->release();
        }
    }

    public static function cleanup(): void {
        global $DB;
        $expired = $DB->get_records_select('clientspreadsheet_batch', 'status = ? AND timecompleted < ?',
            ['completed', time() - 30 * DAYSECS]);
        foreach ($expired as $batch) {
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records('clientspreadsheet_phish', ['batchid' => $batch->id]);
            $DB->delete_records('clientspreadsheet_batch', ['id' => $batch->id]);
            $transaction->allow_commit();
        }
    }
}
