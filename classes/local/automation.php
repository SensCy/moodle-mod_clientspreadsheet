<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
namespace mod_clientspreadsheet\local;
defined('MOODLE_INTERNAL') || die();

/** Company-scoped account provisioning. No Moodle administrative roles are copied. */
class automation {
    public static function enabled(): bool {
        return !empty(get_config('mod_clientspreadsheet', 'automationenabled'));
    }

    public static function profile(int $userid): array {
        global $DB;
        $values = [];
        $records = $DB->get_records_sql('SELECT d.id, f.shortname, d.data, d.dataformat
            FROM {user_info_data} d JOIN {user_info_field} f ON f.id = d.fieldid WHERE d.userid = ?', [$userid]);
        foreach ($records as $record) {
            $values[$record->shortname] = ['data' => (string) $record->data, 'format' => (int) $record->dataformat];
        }
        return $values;
    }

    public static function is_director(int $userid): bool {
        $config = get_config('mod_clientspreadsheet');
        $profile = self::profile($userid);
        return !empty($config->statusfield) && strcasecmp(trim($profile[$config->statusfield]['data'] ?? ''),
            trim($config->directorvalue ?? 'Director')) === 0;
    }

    /** Automation delegates only company management to a configured director. */
    public static function can_request(int $userid): bool {
        global $DB;
        if (!self::enabled() || is_siteadmin($userid)) {
            return true;
        }
        $field = $DB->get_record('user_info_field', ['shortname' => get_config('mod_clientspreadsheet', 'statusfield')]);
        return $field && !empty($field->locked) && self::is_director($userid);
    }

    private static function company(\stdClass $user, array $profile, \stdClass $config): string {
        return trim($config->companyfield === 'institution' ? (string) $user->institution :
            ($profile[$config->companyfield]['data'] ?? ''));
    }

    /** Reject ambiguous cohorts rather than selecting the first membership. */
    public static function company_context(int $requesterid, int $cohortid): array {
        global $DB;
        $config = get_config('mod_clientspreadsheet');
        foreach (['statusfield', 'companyfield', 'phishingfield', 'directorvalue', 'staffvalue', 'phishingvalue'] as $key) {
            if (empty($config->$key)) {
                throw new \moodle_exception('automationnotconfigured', 'clientspreadsheet');
            }
        }
        foreach (['statusfield', 'phishingfield', 'emailfield'] as $key) {
            if (!empty($config->$key) && !$DB->record_exists('user_info_field', ['shortname' => $config->$key])) {
                throw new \moodle_exception('automationnotconfigured', 'clientspreadsheet');
            }
        }
        if ($config->companyfield !== 'institution' &&
                !$DB->record_exists('user_info_field', ['shortname' => $config->companyfield])) {
            throw new \moodle_exception('automationnotconfigured', 'clientspreadsheet');
        }
        if ($config->statusfield === $config->companyfield || $config->statusfield === $config->phishingfield ||
                (!empty($config->emailfield) && in_array($config->emailfield,
                    [$config->statusfield, $config->companyfield, $config->phishingfield], true)) ||
                strcasecmp($config->directorvalue, $config->staffvalue) === 0) {
            throw new \moodle_exception('automationnotconfigured', 'clientspreadsheet');
        }
        if (!self::can_request($requesterid)) {
            throw new \moodle_exception('directorrequired', 'clientspreadsheet');
        }
        $cohorts = spreadsheet_helper::get_user_cohort_ids($requesterid);
        if (count($cohorts) !== 1 || !in_array($cohortid, $cohorts, true)) {
            throw new \moodle_exception('ambiguouscohort', 'clientspreadsheet');
        }
        $requester = $DB->get_record('user', ['id' => $requesterid, 'deleted' => 0, 'suspended' => 0], '*', MUST_EXIST);
        $company = self::company($requester, self::profile($requesterid), $config);
        if ($company === '' || profile_template::excluded($requester->email)) {
            throw new \moodle_exception('ambiguouscompany', 'clientspreadsheet');
        }
        $members = $DB->get_records_sql('SELECT u.* FROM {user} u
            JOIN {cohort_members} cm ON cm.userid = u.id
            WHERE cm.cohortid = ? AND u.deleted = 0 AND u.suspended = 0 ORDER BY u.id', [$cohortid]);
        $candidates = [];
        $phishing = false;
        foreach ($members as $member) {
            if (is_siteadmin($member->id) || isguestuser($member) || profile_template::excluded($member->email)) {
                continue;
            }
            $profile = self::profile($member->id);
            if (self::company($member, $profile, $config) !== $company) {
                // A shared cohort is not a company boundary. Stop all cross-company operations.
                throw new \moodle_exception('ambiguouscompany', 'clientspreadsheet');
            }
            $status = trim($profile[$config->statusfield]['data'] ?? '');
            if (strcasecmp($status, $config->directorvalue) === 0) {
                $phishing = $phishing || profile_template::has_option(
                    $profile[$config->phishingfield]['data'] ?? '', $config->phishingvalue);
            }
            $candidates[] = [$member, $profile, $status];
        }
        return [$config, $company, $candidates, $phishing];
    }

    private static function template(array $candidates, string $status, \stdClass $config, array $fields): array {
        $profiles = [];
        foreach ($candidates as [$user, $custom, $userstatus]) {
            if (strcasecmp($userstatus, $status) !== 0) {
                continue;
            }
            $core = [];
            foreach (profile_template::OPTIONAL_FIELDS as $key) {
                $core[$key] = $user->$key ?? '';
            }
            // Email identity fields must not affect template voting.
            unset($custom[$config->emailfield ?? '']);
            foreach ($fields as $field) {
                if ($field->shortname === ($config->emailfield ?? '')) {
                    continue;
                }
                $custom[$field->shortname] = $custom[$field->shortname] ??
                    ['data' => (string) ($field->defaultdata ?? ''), 'format' => (int) ($field->defaultdataformat ?? 0)];
            }
            $profiles[] = ['core' => $core, 'custom' => $custom];
        }
        return profile_template::most_common($profiles);
    }

    /** Process once, under the same global lock used to close phishing batches. */
    public static function process(string $type, int $id): void {
        global $DB, $CFG;
        if (!self::enabled()) {
            return;
        }
        require_once($CFG->dirroot . '/user/lib.php');
        require_once($CFG->dirroot . '/cohort/lib.php');
        $table = $type === 'addition' ? 'clientspreadsheet_submission' : 'clientspreadsheet_removal';
        $lock = \core\lock\lock_config::get_lock_factory('mod_clientspreadsheet')->get_lock('provisioning', 5);
        if (!$lock) {
            $DB->update_record($table, (object) ['id' => $id, 'automationstatus' => 'review',
                'automationerror' => get_string('automationbusy', 'clientspreadsheet'), 'timemodified' => time()]);
            return;
        }
        try {
            $request = $DB->get_record($table, ['id' => $id], '*', MUST_EXIST);
            if (!in_array($request->automationstatus, ['queued', 'review'], true)) {
                return;
            }
            try {
                $transaction = $DB->start_delegated_transaction();
                [$config, $company, $candidates, $phishing] = self::company_context((int) $request->userid,
                    (int) $request->cohortid);
                $result = $type === 'addition' ? self::add_users($request, $config, $company, $candidates, $phishing) :
                    self::remove_user($request, $config, $company, $candidates, $phishing);
                $DB->update_record($table, (object) ['id' => $id, 'automationstatus' => 'done', 'automationerror' => '',
                    'automationresult' => json_encode($result), 'status' => 'completed', 'timereviewed' => time(),
                    'timemodified' => time()]);
                $transaction->allow_commit();
            } catch (\Throwable $error) {
                if (isset($transaction) && !$transaction->is_disposed()) {
                    try {
                        $transaction->rollback($error);
                    } catch (\Throwable $rolledback) {
                        // Store only a safe, actionable message; never SQL, credentials or stack traces.
                    }
                }
                $message = $error instanceof \moodle_exception && $error->module === 'clientspreadsheet' ?
                    $error->getMessage() : get_string('automationunexpected', 'clientspreadsheet');
                $DB->update_record($table, (object) ['id' => $id, 'automationstatus' => 'review',
                    'automationerror' => $message, 'timemodified' => time()]);
            }
        } finally {
            $lock->release();
        }
    }

    private static function add_users(\stdClass $request, \stdClass $config, string $company,
            array $candidates, bool $phishing): array {
        global $DB, $CFG;
        $items = spreadsheet_helper::decode_requested_items($request->requesteditems);
        if (!$items || count($items) > 500) {
            throw new \moodle_exception('invalidprovisioningrows', 'clientspreadsheet');
        }
        $fields = $DB->get_records('user_info_field');
        $result = [];
        $templates = [];
        foreach ($items as $item) {
            $normalised = [];
            foreach ($item as $key => $value) {
                $normalised[strtolower(str_replace([' ', '_', '-'], '', $key))] = trim((string) $value);
            }
            $email = \core_text::strtolower($normalised['email'] ?? '');
            $firstname = $normalised['firstname'] ?? '';
            $lastname = $normalised['lastname'] ?? '';
            $role = strtolower(($normalised['role'] ?? '') ?: 'member');
            if (!validate_email($email) || profile_template::excluded($email) || $firstname === '' || $lastname === '' ||
                    !in_array($role, ['member', 'staff', 'admin', 'director'], true) ||
                    \core_text::strlen($email) > 100 || \core_text::strlen($firstname) > 100 ||
                    \core_text::strlen($lastname) > 100) {
                throw new \moodle_exception('invalidprovisioningrows', 'clientspreadsheet');
            }
            if ($DB->record_exists_sql('SELECT id FROM {user} WHERE LOWER(email) = ? OR (username = ? AND mnethostid = ?)',
                    [$email, $email, $CFG->mnet_localhost_id])) {
                throw new \moodle_exception('duplicateaccount', 'clientspreadsheet');
            }
            $status = in_array($role, ['admin', 'director'], true) ? $config->directorvalue : $config->staffvalue;
            $template = $templates[$status] ??= self::template($candidates, $status, $config, $fields);
            $user = (object) $template['core'];
            $user->firstname = $firstname;
            $user->lastname = $lastname;
            $user->email = $email;
            $user->username = $email;
            $user->auth = 'manual';
            $user->confirmed = 1;
            $user->mnethostid = $CFG->mnet_localhost_id;
            $user->password = AUTH_PASSWORD_NOT_CACHED;
            if (strpos((string) ($user->description ?? ''), '@@PLUGINFILE@@') !== false) {
                throw new \moodle_exception('uniquetemplatefield', 'clientspreadsheet');
            }
            // The standard cron flow generates and emails an individual password after commit.
            $user->id = user_create_user($user, false, false);
            foreach ($fields as $field) {
                $value = $template['custom'][$field->shortname] ?? ['data' => '', 'format' => 0];
                if ($field->shortname === ($config->emailfield ?? '')) {
                    $value = ['data' => $email, 'format' => FORMAT_PLAIN];
                } else if ($field->shortname === $config->statusfield) {
                    $value = ['data' => $status, 'format' => FORMAT_PLAIN];
                }
                if ((!empty($field->forceunique) && $value['data'] !== '' &&
                        $field->shortname !== ($config->emailfield ?? '')) ||
                        ($field->datatype === 'text' && !empty($field->param3) && $value['data'] !== '') ||
                        (!empty($field->required) && $value['data'] === '') ||
                        strpos($value['data'], '@@PLUGINFILE@@') !== false) {
                    throw new \moodle_exception('uniquetemplatefield', 'clientspreadsheet');
                }
                if (!empty($field->forceunique) && $DB->record_exists_sql('SELECT id FROM {user_info_data}
                        WHERE fieldid = ? AND ' . $DB->sql_compare_text('data') . ' = ' . $DB->sql_compare_text('?'),
                        [$field->id, $value['data']])) {
                    throw new \moodle_exception('uniquetemplatefield', 'clientspreadsheet');
                }
                // Copy the stored representation, preserving multicheckbox values and rich-text formats.
                $DB->insert_record('user_info_data', (object) ['userid' => $user->id, 'fieldid' => $field->id,
                    'data' => $value['data'], 'dataformat' => $value['format']]);
            }
            cohort_add_member($request->cohortid, $user->id);
            set_user_preference('auth_forcepasswordchange', 1, $user);
            set_user_preference('create_password', 1, $user);
            \core\event\user_created::create_from_userid($user->id)->trigger();
            $snapshot = ['firstname' => $firstname, 'lastname' => $lastname, 'email' => $email,
                'company' => $company, 'employee_status' => $status];
            if ($phishing) {
                phishing_batches::append('addition', $request, $user->id, $snapshot);
            }
            $result[] = ['userid' => $user->id, 'email' => $email, 'phishing' => $phishing];
        }
        return $result;
    }

    private static function remove_user(\stdClass $request, \stdClass $config, string $company,
            array $candidates, bool $phishing): array {
        global $DB;
        $target = null;
        foreach ($candidates as [$user, $profile, $status]) {
            if ((int) $user->id === (int) $request->targetuserid) {
                $target = $user;
                break;
            }
        }
        if (!$target || (int) $target->id === (int) $request->userid || is_siteadmin($target->id) ||
                count(spreadsheet_helper::get_user_cohort_ids($target->id)) !== 1) {
            throw new \moodle_exception('removalnotallowed', 'clientspreadsheet');
        }
        $directors = array_filter($candidates, static fn($candidate) =>
            strcasecmp($candidate[2], $config->directorvalue) === 0);
        if (strcasecmp($status, $config->directorvalue) === 0 && count($directors) <= 1) {
            throw new \moodle_exception('lastdirector', 'clientspreadsheet');
        }
        $snapshot = ['firstname' => $target->firstname, 'lastname' => $target->lastname, 'email' => $target->email,
            'company' => $company, 'employee_status' => $status];
        // A director may have disabled phishing since this particular account was added.
        $phishing = $phishing || profile_template::has_option($profile[$config->phishingfield]['data'] ?? '',
            $config->phishingvalue);
        if ($phishing) {
            phishing_batches::append('removal', $request, $target->id, $snapshot);
        }
        // Suspension preserves training history while immediately preventing future logins.
        user_update_user((object) ['id' => $target->id, 'suspended' => 1], false);
        if (method_exists(\core\session\manager::class, 'destroy_user_sessions')) {
            \core\session\manager::destroy_user_sessions($target->id);
        } else {
            // Compatibility with Moodle versions before the 4.5 session API rename.
            \core\session\manager::kill_user_sessions($target->id);
        }
        return [['userid' => $target->id, 'email' => $target->email, 'action' => 'suspended', 'phishing' => $phishing]];
    }

    /** Archive a reviewed exception after staff explicitly handle it outside automation. */
    public static function resolve_manually(string $type, int $id): void {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('mod_clientspreadsheet')->get_lock('provisioning', 30);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            $table = $type === 'addition' ? 'clientspreadsheet_submission' : 'clientspreadsheet_removal';
            $request = $DB->get_record($table, ['id' => $id], '*', MUST_EXIST);
            if ($request->automationstatus === 'review') {
                $request->automationstatus = 'manual';
                $type === 'addition' ? spreadsheet_helper::complete_submission($request) :
                    spreadsheet_helper::complete_removal_request($request);
                $DB->set_field($table, 'automationstatus', 'manual', ['id' => $id]);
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
}
