<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
namespace mod_clientspreadsheet\local;
defined('MOODLE_INTERNAL') || die();

/** Provider template shared by additions and removals. */
class phishing_format {
    /** Preserve the supplied CSV's spelling, capitalization and column order. */
    public const COLUMNS = ['username', 'Email', 'firstname', 'lastname', 'profile_field_employee_status',
        'profile_field_company', 'profile_field_training_group', 'profile_field_companysector',
        'profile_field_enrollment', 'cohort1'];

    /** Capture values at processing time, so completed downloads never depend on later profile edits. */
    public static function snapshot(\stdClass $user, array $profile, \stdClass $config, int $cohortid): array {
        global $DB;
        $cohort = $DB->get_record('cohort', ['id' => $cohortid], '*', MUST_EXIST);
        $enrollment = $profile[$config->phishingfield]['data'] ?? '';
        $decoded = json_decode($enrollment, true);
        $options = is_array($decoded) ? array_values($decoded) : preg_split('/[\r\n,;|]+/', $enrollment);
        $options = array_filter(array_map(static fn($value) => is_scalar($value) ? trim((string) $value) : '', $options),
            static fn($value) => $value !== '');
        return [
            'username' => $user->username,
            'Email' => $user->email,
            'firstname' => $user->firstname,
            'lastname' => $user->lastname,
            'profile_field_employee_status' => $profile[$config->statusfield]['data'] ?? '',
            'profile_field_company' => $config->companyfield === 'institution' ? $user->institution :
                ($profile[$config->companyfield]['data'] ?? ''),
            'profile_field_training_group' => $profile['training_group']['data'] ?? '',
            'profile_field_companysector' => $profile['companysector']['data'] ?? '',
            'profile_field_enrollment' => implode('|', $options),
            'cohort1' => trim((string) $cohort->idnumber) !== '' ? $cohort->idnumber : $cohort->name,
        ];
    }

    /** Older snapshots retain their recorded values; missing historical data stays blank. */
    public static function values(array $snapshot): array {
        $legacy = ['Email' => 'email', 'profile_field_employee_status' => 'employee_status',
            'profile_field_company' => 'company'];
        $values = [];
        foreach (self::COLUMNS as $column) {
            $values[] = (string) ($snapshot[$column] ?? $snapshot[$legacy[$column] ?? ''] ?? '');
        }
        return $values;
    }
}
