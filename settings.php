<?php
// This file is part of Moodle - http://moodle.org/
// Licensed under the GNU GPL v3 or later.
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $fields = ['' => get_string('choose')];
    foreach ($DB->get_records('user_info_field', null, 'sortorder') as $field) {
        $fields[$field->shortname] = format_string($field->name) . ' (' . $field->shortname . ')';
    }
    $settings->add(new admin_setting_configcheckbox('mod_clientspreadsheet/automationenabled',
        get_string('automationenabled', 'clientspreadsheet'), get_string('automationenabled_desc', 'clientspreadsheet'), 0));
    foreach (['statusfield', 'companyfield', 'phishingfield', 'emailfield'] as $key) {
        $options = $fields;
        if ($key === 'companyfield') {
            $options['institution'] = get_string('institution');
        }
        $settings->add(new admin_setting_configselect('mod_clientspreadsheet/' . $key,
            get_string($key, 'clientspreadsheet'), get_string($key . '_desc', 'clientspreadsheet'), '', $options));
    }
    foreach (['directorvalue' => 'Director', 'staffvalue' => 'Staff', 'phishingvalue' => 'Phishing'] as $key => $default) {
        $settings->add(new admin_setting_configtext('mod_clientspreadsheet/' . $key,
            get_string($key, 'clientspreadsheet'), '', $default, PARAM_TEXT));
    }
}
