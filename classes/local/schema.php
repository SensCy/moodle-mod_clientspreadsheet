<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
namespace mod_clientspreadsheet\local;
defined('MOODLE_INTERNAL') || die();

/** Version 0.5.0 database migration. */
class schema {
    public static function upgrade(): void {
        global $DB;
        $manager = $DB->get_manager();
        $batch = new \xmldb_table('clientspreadsheet_batch');
        $batch->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $batch->add_field('requesttype', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'addition');
        $batch->add_field('status', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'open');
        foreach (['completedby', 'timecreated', 'timecompleted'] as $name) {
            $batch->add_field($name, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        }
        $batch->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $batch->add_index('type_status', XMLDB_INDEX_NOTUNIQUE, ['requesttype', 'status']);
        $rows = new \xmldb_table('clientspreadsheet_phish');
        $rows->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        foreach (['batchid', 'clientspreadsheetid'] as $name) {
            $rows->add_field($name, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        }
        $rows->add_field('requesttype', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'addition');
        foreach (['requestid', 'targetuserid', 'requestedby'] as $name) {
            $rows->add_field($name, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        }
        $rows->add_field('snapshot', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
        $rows->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $rows->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $rows->add_key('batch_fk', XMLDB_KEY_FOREIGN, ['batchid'], 'clientspreadsheet_batch', ['id']);
        $rows->add_index('source_user', XMLDB_INDEX_UNIQUE, ['requesttype', 'requestid', 'targetuserid']);
        foreach ([$batch, $rows] as $table) {
            if (!$manager->table_exists($table)) {
                $manager->create_table($table);
            }
        }
    }
}
