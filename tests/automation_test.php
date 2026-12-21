<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
namespace mod_clientspreadsheet;
use mod_clientspreadsheet\local\automation;
use mod_clientspreadsheet\local\phishing_batches;
use mod_clientspreadsheet\local\phishing_format;
use mod_clientspreadsheet\local\profile_template;
defined('MOODLE_INTERNAL') || die();

/** @covers \mod_clientspreadsheet\local\automation */
final class automation_test extends \advanced_testcase {
    private $cohort;
    private $director;
    private $staff;
    private $instance;
    private $fields;

    protected function setUp(): void {
        parent::setUp();
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->fields = [];
        foreach (['status', 'company', 'enrollment', 'companyemail', 'optional'] as $name) {
            $this->fields[$name] = $generator->create_custom_profile_field(['shortname' => $name,
                'name' => ucfirst($name), 'datatype' => 'text',
                'locked' => 1]);
        }
        foreach (['statusfield' => 'status', 'companyfield' => 'company', 'phishingfield' => 'enrollment',
                'emailfield' => 'companyemail', 'directorvalue' => 'Director', 'staffvalue' => 'Staff',
                'phishingvalue' => 'Phishing', 'automationenabled' => 1] as $key => $value) {
            set_config($key, $value, 'mod_clientspreadsheet');
        }
        $this->cohort = $generator->create_cohort();
        $this->director = $this->member('Director', 'director@example.com');
        $this->staff = $this->member('Staff', 'staff@example.com');
        $course = $generator->create_course();
        $this->instance = $generator->create_module('clientspreadsheet', ['course' => $course->id]);
        $this->setUser($this->director);
    }

    private function member(string $status, string $email, string $company = 'Company A', string $optional = 'Same'): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user(['email' => $email, 'institution' => $company,
            'department' => 'Training', 'city' => 'Detroit', 'country' => 'US']);
        foreach (['status' => $status, 'company' => $company, 'enrollment' => "Training\nPhishing",
                'companyemail' => $email, 'optional' => $optional] as $key => $value) {
            $DB->insert_record('user_info_data', (object) ['userid' => $user->id,
                'fieldid' => $this->fields[$key]->id, 'data' => $value, 'dataformat' => FORMAT_PLAIN]);
        }
        cohort_add_member($this->cohort->id, $user->id);
        return $user;
    }

    private function request(array $items, string $state = 'queued'): int {
        global $DB;
        return $DB->insert_record('clientspreadsheet_submission', (object) [
            'clientspreadsheetid' => $this->instance->id, 'course' => $this->instance->course,
            'cohortid' => $this->cohort->id, 'userid' => $this->director->id,
            'filename' => 'manual', 'requesteditems' => json_encode($items),
            'automationstatus' => $state, 'timecreated' => time(), 'timemodified' => time()]);
    }

    private function item(string $email = 'new@example.com', string $role = 'member'): array {
        return ['first name' => 'New', 'last name' => 'Person', 'email' => $email, 'role' => $role];
    }

    public function test_creation_copies_profile_assigns_cohort_and_queues_password_email(): void {
        global $DB;
        $id = $this->request([$this->item()]);
        automation::process('addition', $id);
        $request = $DB->get_record('clientspreadsheet_submission', ['id' => $id]);
        $this->assertSame('done', $request->automationstatus, $request->automationerror ?? '');
        $user = $DB->get_record('user', ['email' => 'new@example.com'], '*', MUST_EXIST);
        $this->assertSame('New', $user->firstname);
        $this->assertSame('new@example.com', $user->username);
        $this->assertSame('Training', $user->department);
        $this->assertTrue(cohort_is_member($this->cohort->id, $user->id));
        $profile = automation::profile($user->id);
        $this->assertSame('Staff', $profile['status']['data']);
        $this->assertSame('new@example.com', $profile['companyemail']['data']);
        $this->assertSame("Training\nPhishing", $profile['enrollment']['data']);
        $this->assertEquals(1, get_user_preferences('create_password', 0, $user->id));
        $this->assertFalse(is_siteadmin($user->id));
        $this->assertEquals(1, $DB->count_records('clientspreadsheet_phish'));
        automation::process('addition', $id);
        $this->assertEquals(1, $DB->count_records('clientspreadsheet_phish'));
        $this->assertEquals(1, $DB->count_records('user', ['email' => 'new@example.com']));
    }

    public function test_admin_means_director_profile_and_never_site_administrator(): void {
        global $DB;
        $id = $this->request([$this->item('newdirector@example.com', 'admin')]);
        automation::process('addition', $id);
        $user = $DB->get_record('user', ['email' => 'newdirector@example.com'], '*', MUST_EXIST);
        $this->assertSame('Director', automation::profile($user->id)['status']['data']);
        $this->assertFalse(is_siteadmin($user->id));
        $this->assertFalse($DB->record_exists('role_assignments', ['userid' => $user->id]));
    }

    public function test_duplicate_in_bulk_rolls_back_entire_request(): void {
        global $DB;
        $id = $this->request([$this->item(), $this->item('staff@example.com')]);
        automation::process('addition', $id);
        $this->assertFalse($DB->record_exists('user', ['email' => 'new@example.com']));
        $this->assertEquals(0, $DB->count_records('clientspreadsheet_phish'));
        $this->assertSame('review', $DB->get_field('clientspreadsheet_submission', 'automationstatus', ['id' => $id]));
    }

    public function test_legacy_requests_never_run_automatically(): void {
        global $DB;
        $id = $this->request([$this->item()], 'legacy');
        automation::process('addition', $id);
        $this->assertFalse($DB->record_exists('user', ['email' => 'new@example.com']));
    }

    public function test_background_task_recovers_queued_requests_only(): void {
        global $DB;
        $this->request([$this->item()]);
        $this->request([$this->item('legacy@example.com')], 'legacy');
        $task = new \mod_clientspreadsheet\task\process_queued_requests();
        $task->execute();
        $this->assertTrue($DB->record_exists('user', ['email' => 'new@example.com']));
        $this->assertFalse($DB->record_exists('user', ['email' => 'legacy@example.com']));
    }

    public function test_score_accounts_do_not_influence_templates_or_company_boundary(): void {
        global $DB;
        $this->member('Staff', 'score@sentiscore.com', 'Another company', 'Different');
        $this->member('Staff', 'score@senscyscore.com', 'Another company', 'Different');
        $id = $this->request([$this->item()]);
        automation::process('addition', $id);
        $this->assertSame('done', $DB->get_field('clientspreadsheet_submission', 'automationstatus', ['id' => $id]));
    }

    public function test_cross_company_cohort_is_not_a_valid_boundary(): void {
        global $DB;
        $this->member('Staff', 'other@example.com', 'Company B');
        $id = $this->request([$this->item()]);
        automation::process('addition', $id);
        $this->assertSame('review', $DB->get_field('clientspreadsheet_submission', 'automationstatus', ['id' => $id]));
        $this->assertFalse($DB->record_exists('user', ['email' => 'new@example.com']));
    }

    public function test_most_common_profile_wins_and_ties_are_reviewed(): void {
        global $DB;
        $this->member('Staff', 'variant@example.com', 'Company A', 'Different');
        $id = $this->request([$this->item()]);
        automation::process('addition', $id);
        $this->assertSame('review', $DB->get_field('clientspreadsheet_submission', 'automationstatus', ['id' => $id]));
        $this->member('Staff', 'common@example.com');
        automation::process('addition', $id);
        $user = $DB->get_record('user', ['email' => 'new@example.com'], '*', MUST_EXIST);
        $this->assertSame('Same', automation::profile($user->id)['optional']['data']);
    }

    public function test_no_phishing_export_without_director_enrollment(): void {
        global $DB;
        $DB->set_field('user_info_data', 'data', 'No phishing', ['userid' => $this->director->id,
            'fieldid' => $this->fields['enrollment']->id]);
        $id = $this->request([$this->item()]);
        automation::process('addition', $id);
        $this->assertTrue($DB->record_exists('user', ['email' => 'new@example.com']));
        $this->assertEquals(0, $DB->count_records('clientspreadsheet_phish'));
    }

    public function test_provider_template_snapshots_all_columns_for_addition_and_removal(): void {
        global $DB;
        foreach (['training_group' => 'Group U', 'companysector' => 'Real Estate'] as $name => $value) {
            $field = $this->getDataGenerator()->create_custom_profile_field([
                'shortname' => $name, 'name' => $name, 'datatype' => 'text']);
            $DB->insert_record('user_info_data', (object) ['userid' => $this->staff->id,
                'fieldid' => $field->id, 'data' => $value, 'dataformat' => FORMAT_PLAIN]);
        }
        $DB->set_field('cohort', 'idnumber', 'CompanyACohort', ['id' => $this->cohort->id]);
        // Director eligibility includes new staff even when staff enrollment omits Phishing.
        $DB->set_field('user_info_data', 'data', "SecureApps\nTraining", ['userid' => $this->staff->id,
            'fieldid' => $this->fields['enrollment']->id]);
        automation::process('addition', $this->request([$this->item()]));
        $addition = $DB->get_record('clientspreadsheet_phish', ['requesttype' => 'addition'], '*', MUST_EXIST);
        $snapshot = json_decode($addition->snapshot, true);
        $this->assertSame(['username', 'Email', 'firstname', 'lastname', 'profile_field_employee_status',
            'profile_field_company', 'profile_field_training_group', 'profile_field_companysector',
            'profile_field_enrollment', 'cohort1'], phishing_format::COLUMNS);
        $expected = ['new@example.com', 'new@example.com', 'New', 'Person', 'Staff', 'Company A',
            'Group U', 'Real Estate', 'SecureApps|Training', 'CompanyACohort'];
        $this->assertSame($expected, phishing_format::values($snapshot));
        $user = $DB->get_record('user', ['email' => 'new@example.com'], '*', MUST_EXIST);
        $id = $DB->insert_record('clientspreadsheet_removal', (object) [
            'clientspreadsheetid' => $this->instance->id, 'course' => $this->instance->course,
            'cohortid' => $this->cohort->id, 'userid' => $this->director->id,
            'targetuserid' => $user->id, 'automationstatus' => 'queued', 'timecreated' => time()]);
        automation::process('removal', $id);
        $removal = $DB->get_record('clientspreadsheet_phish', ['requesttype' => 'removal'], '*', MUST_EXIST);
        $this->assertSame($expected, phishing_format::values(json_decode($removal->snapshot, true)));
        $DB->set_field('cohort', 'idnumber', 'Changed', ['id' => $this->cohort->id]);
        $DB->set_field('user', 'firstname', 'Changed', ['id' => $user->id]);
        $this->assertSame($expected, phishing_format::values(json_decode(
            $DB->get_field('clientspreadsheet_phish', 'snapshot', ['id' => $addition->id]), true)));
    }

    public function test_legacy_phishing_snapshots_keep_recorded_values_and_missing_fields_blank(): void {
        $this->assertSame(['', 'old@example.com', 'Old', 'Person', 'Staff', 'Company A', '', '', '', ''],
            phishing_format::values(['email' => 'old@example.com', 'firstname' => 'Old', 'lastname' => 'Person',
                'employee_status' => 'Staff', 'company' => 'Company A']));
    }

    public function test_completion_freezes_batch_and_new_requests_start_another(): void {
        global $DB;
        automation::process('addition', $this->request([$this->item()]));
        $batch = $DB->get_record('clientspreadsheet_batch', ['status' => 'open'], '*', MUST_EXIST);
        phishing_batches::complete($batch->id, 1);
        automation::process('addition', $this->request([$this->item('second@example.com')]));
        $this->assertEquals(2, $DB->count_records('clientspreadsheet_batch'));
        $this->assertEquals(1, $DB->count_records('clientspreadsheet_phish', ['batchid' => $batch->id]));
        $DB->set_field('clientspreadsheet_batch', 'timecompleted', time() - 31 * DAYSECS, ['id' => $batch->id]);
        phishing_batches::cleanup();
        $this->assertFalse($DB->record_exists('clientspreadsheet_batch', ['id' => $batch->id]));
        $this->assertEquals(1, $DB->count_records('clientspreadsheet_phish'));
    }

    public function test_stale_batch_completion_is_rejected(): void {
        global $DB;
        automation::process('addition', $this->request([$this->item()]));
        $batch = $DB->get_record('clientspreadsheet_batch', ['status' => 'open'], '*', MUST_EXIST);
        $this->expectException(\moodle_exception::class);
        phishing_batches::complete($batch->id, 0);
    }

    public function test_removal_suspends_preserves_history_and_queues_separate_phishing_batch(): void {
        global $DB;
        $id = $DB->insert_record('clientspreadsheet_removal', (object) [
            'clientspreadsheetid' => $this->instance->id, 'course' => $this->instance->course,
            'cohortid' => $this->cohort->id, 'userid' => $this->director->id,
            'targetuserid' => $this->staff->id, 'automationstatus' => 'queued', 'timecreated' => time()]);
        automation::process('removal', $id);
        $request = $DB->get_record('clientspreadsheet_removal', ['id' => $id]);
        $this->assertSame('done', $request->automationstatus, $request->automationerror ?? '');
        $user = $DB->get_record('user', ['id' => $this->staff->id]);
        $this->assertEquals(1, $user->suspended);
        $this->assertEquals(0, $user->deleted);
        $this->assertTrue(cohort_is_member($this->cohort->id, $user->id));
        $this->assertEquals(1, $DB->count_records('clientspreadsheet_batch', ['requesttype' => 'removal']));
    }

    public function test_removal_keeps_phishing_work_when_director_enrollment_was_disabled(): void {
        global $DB;
        $DB->set_field('user_info_data', 'data', 'Training', ['userid' => $this->director->id,
            'fieldid' => $this->fields['enrollment']->id]);
        $this->test_removal_suspends_preserves_history_and_queues_separate_phishing_batch();
    }

    public function test_manually_resolved_exceptions_are_never_replayed(): void {
        global $DB;
        $id = $this->request([$this->item()], 'review');
        $this->setAdminUser();
        automation::resolve_manually('addition', $id);
        automation::process('addition', $id);
        $record = $DB->get_record('clientspreadsheet_submission', ['id' => $id]);
        $this->assertSame('manual', $record->automationstatus);
        $this->assertSame('completed', $record->status);
        $this->assertEquals(2, $record->reviewerid);
        $this->assertFalse($DB->record_exists('user', ['email' => 'new@example.com']));
    }

    public function test_staff_cannot_request_automated_changes(): void {
        global $DB;
        $id = $this->request([$this->item()]);
        $DB->set_field('clientspreadsheet_submission', 'userid', $this->staff->id, ['id' => $id]);
        automation::process('addition', $id);
        $this->assertSame('review', $DB->get_field('clientspreadsheet_submission', 'automationstatus', ['id' => $id]));
        $this->assertFalse($DB->record_exists('user', ['email' => 'new@example.com']));
    }

    public function test_unlocked_employee_status_cannot_authorize_account_changes(): void {
        global $DB;
        $DB->set_field('user_info_field', 'locked', 0, ['id' => $this->fields['status']->id]);
        $id = $this->request([$this->item()]);
        automation::process('addition', $id);
        $this->assertSame('review', $DB->get_field('clientspreadsheet_submission', 'automationstatus', ['id' => $id]));
        $this->assertFalse($DB->record_exists('user', ['email' => 'new@example.com']));
    }

    public function test_requester_with_multiple_cohorts_requires_review(): void {
        global $DB;
        $other = $this->getDataGenerator()->create_cohort();
        cohort_add_member($other->id, $this->director->id);
        $id = $this->request([$this->item()]);
        automation::process('addition', $id);
        $this->assertSame('review', $DB->get_field('clientspreadsheet_submission', 'automationstatus', ['id' => $id]));
        $this->assertFalse($DB->record_exists('user', ['email' => 'new@example.com']));
    }

    public function test_other_company_requests_share_the_running_phishing_batch(): void {
        global $DB;
        automation::process('addition', $this->request([$this->item()]));
        $this->cohort = $this->getDataGenerator()->create_cohort();
        $this->director = $this->member('Director', 'director-b@example.com', 'Company B');
        $this->member('Staff', 'staff-b@example.com', 'Company B');
        $this->setUser($this->director);
        automation::process('addition', $this->request([$this->item('new-b@example.com')]));
        $this->assertEquals(1, $DB->count_records('clientspreadsheet_batch'));
        $this->assertEquals(2, $DB->count_records('clientspreadsheet_phish'));
    }

    public function test_unique_profile_fields_require_review_instead_of_duplicate_values(): void {
        global $DB;
        $DB->set_field('user_info_field', 'forceunique', 1, ['id' => $this->fields['optional']->id]);
        $id = $this->request([$this->item()]);
        automation::process('addition', $id);
        $this->assertSame('review', $DB->get_field('clientspreadsheet_submission', 'automationstatus', ['id' => $id]));
        $this->assertFalse($DB->record_exists('user', ['email' => 'new@example.com']));
    }

    public function test_optional_bulk_role_is_preserved_without_requiring_a_role_column(): void {
        $validator = new \mod_clientspreadsheet\local\validator();
        $method = new \ReflectionMethod($validator, 'build_requested_items');
        $method->setAccessible(true);
        $items = $method->invoke($validator, ['email', 'first name', 'last name', 'role'],
            [['bulk@example.com', 'Bulk', 'User', 'admin']], ['email', 'first name', 'last name']);
        $this->assertSame('admin', $items[0]['role']);
        $items = $method->invoke($validator, ['email', 'first name', 'last name'],
            [['bulk@example.com', 'Bulk', 'User']], ['email', 'first name', 'last name']);
        $this->assertArrayNotHasKey('role', $items[0]);
    }

    public function test_upgrade_preserves_old_requests_and_matches_fresh_install_schema(): void {
        global $DB, $CFG;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/clientspreadsheet/db/upgrade.php');
        $id = $this->request([$this->item()], 'legacy');
        $manager = $DB->get_manager();
        foreach (['clientspreadsheet_submission', 'clientspreadsheet_removal'] as $table) {
            foreach (['automationstatus', 'automationerror', 'automationresult'] as $field) {
                $manager->drop_field(new \xmldb_table($table), new \xmldb_field($field));
            }
        }
        $manager->drop_table(new \xmldb_table('clientspreadsheet_phish'));
        $manager->drop_table(new \xmldb_table('clientspreadsheet_batch'));
        set_config('version', 2026091001, 'mod_clientspreadsheet');
        $DB->set_field('clientspreadsheet', 'name', 'Request Adding a New User', ['id' => $this->instance->id]);
        $DB->set_field('course', 'fullname', 'Request Adding a New User', ['id' => $this->instance->course]);
        $this->assertTrue(xmldb_clientspreadsheet_upgrade(2026091001));
        $this->assertSame('legacy', $DB->get_field('clientspreadsheet_submission', 'automationstatus', ['id' => $id]));
        $this->assertSame('Add and remove users', $DB->get_field('course', 'fullname', ['id' => $this->instance->course]));
        $schema = new \xmldb_file($CFG->dirroot . '/mod/clientspreadsheet/db/install.xml');
        $this->assertTrue($schema->loadXMLStructure());
        $differences = $manager->check_database_schema($schema->getStructure(), ['extratables' => false]);
        $this->assertSame([], $differences);
        automation::process('addition', $id);
        $this->assertFalse($DB->record_exists('user', ['email' => 'new@example.com']));
    }
}
