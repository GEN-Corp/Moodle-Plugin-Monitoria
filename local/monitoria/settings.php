<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Admin settings for local_monitoria (including Firebase Security & Sync).
 *
 * @package    local_monitoria
 * @copyright  2026 GEN Corp / NextCodeGen
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_monitoria',
        get_string('pluginname', 'local_monitoria')
    );

    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading(
            'local_monitoria/firebaseheading',
            get_string('settings_firebase_heading', 'local_monitoria'),
            get_string('settings_firebase_desc', 'local_monitoria')
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_monitoria/firebase_enabled',
            get_string('settings_firebase_enabled', 'local_monitoria'),
            get_string('settings_firebase_enabled_desc', 'local_monitoria'),
            0
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_monitoria/firebase_require_verification',
            get_string('settings_firebase_require_verification', 'local_monitoria'),
            get_string('settings_firebase_require_verification_desc', 'local_monitoria'),
            0
        ));

        $settings->add(new admin_setting_configtext(
            'local_monitoria/firebase_project_id',
            get_string('settings_firebase_project_id', 'local_monitoria'),
            get_string('settings_firebase_project_id_desc', 'local_monitoria'),
            '',
            PARAM_ALPHANUMEXT
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_monitoria/firebase_api_key',
            get_string('settings_firebase_api_key', 'local_monitoria'),
            get_string('settings_firebase_api_key_desc', 'local_monitoria'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_monitoria/firebase_auth_domain',
            get_string('settings_firebase_auth_domain', 'local_monitoria'),
            get_string('settings_firebase_auth_domain_desc', 'local_monitoria'),
            '',
            PARAM_HOST
        ));

        $settings->add(new admin_setting_configtext(
            'local_monitoria/firebase_database_url',
            get_string('settings_firebase_database_url', 'local_monitoria'),
            get_string('settings_firebase_database_url_desc', 'local_monitoria'),
            '',
            PARAM_URL
        ));

        $settings->add(new admin_setting_heading(
            'local_monitoria/meetheading',
            get_string('settings_meet_heading', 'local_monitoria'),
            get_string('settings_meet_desc', 'local_monitoria')
        ));

        $settings->add(new admin_setting_configtext(
            'local_monitoria/default_meet_url',
            get_string('settings_default_meet_url', 'local_monitoria'),
            get_string('settings_default_meet_url_desc', 'local_monitoria'),
            'https://meet.google.com/new',
            PARAM_URL
        ));
    }
}
