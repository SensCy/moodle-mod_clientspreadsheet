<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
namespace mod_clientspreadsheet\local;
defined('MOODLE_INTERNAL') || die();

/** Pure profile-selection rules shared by provisioning and its tests. */
class profile_template {
    /** Standard optional profile fields; identity, credentials and privileges are never cloned. */
    public const OPTIONAL_FIELDS = ['institution', 'department', 'city', 'country', 'timezone', 'lang',
        'phone1', 'phone2', 'address', 'url', 'description', 'descriptionformat'];

    public static function excluded(string $email): bool {
        return (bool) preg_match('/@(senscyscore|sentiscore)\.com$/i', trim($email));
    }

    /** Match an entire enrollment option, never a substring such as "No phishing". */
    public static function has_option(string $data, string $option): bool {
        $decoded = json_decode($data, true);
        $values = is_array($decoded) ? array_values($decoded) : preg_split('/[\r\n,;|]+/', $data);
        foreach ($values as $value) {
            if (is_scalar($value) && strcasecmp(trim((string) $value), trim($option)) === 0) {
                return true;
            }
        }
        return false;
    }

    /** Select a complete, existing profile with the largest number of identical peers. */
    public static function most_common(array $profiles): array {
        if (!$profiles) {
            throw new \moodle_exception('notemplate', 'clientspreadsheet');
        }
        $groups = [];
        foreach ($profiles as $profile) {
            ksort($profile['core']);
            ksort($profile['custom']);
            $signature = json_encode([$profile['core'], $profile['custom']]);
            if (!isset($groups[$signature])) {
                $groups[$signature] = ['count' => 0, 'profile' => $profile];
            }
            $groups[$signature]['count']++;
        }
        usort($groups, static fn($a, $b) => $b['count'] <=> $a['count']);
        if (isset($groups[1]) && $groups[0]['count'] === $groups[1]['count']) {
            throw new \moodle_exception('tiedtemplates', 'clientspreadsheet');
        }
        return $groups[0]['profile'];
    }
}
