<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Site administration settings for mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$disabled = $module->is_enabled() === false;

$ADMIN->add('modsettings', new admin_category(
    'modspotplayerfolder',
    new lang_string('pluginname', 'mod_spotplayer'),
    $disabled
));

$settings = new admin_settingpage(
    $section,
    get_string('settings', 'mod_spotplayer'),
    'moodle/site:config',
    $disabled
);

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'mod_spotplayer/revokeinfo',
        get_string('revokeinfo', 'mod_spotplayer'),
        get_string('revokeinfo_desc', 'mod_spotplayer')
    ));

    $settings->add(new admin_setting_heading(
        'mod_spotplayer/apiheading',
        get_string('apiheading', 'mod_spotplayer'),
        ''
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'mod_spotplayer/apikey',
        get_string('apikey', 'mod_spotplayer'),
        get_string('apikey_desc', 'mod_spotplayer'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'mod_spotplayer/domain',
        get_string('domain', 'mod_spotplayer'),
        get_string('domain_desc', 'mod_spotplayer'),
        '',
        '/^(app[0-9]?(\.[a-z0-9\-]+){2,})?$/'
    ));

    $settings->add(new admin_setting_configcheckbox(
        'mod_spotplayer/testmode',
        get_string('testmode', 'mod_spotplayer'),
        get_string('testmode_desc', 'mod_spotplayer'),
        0
    ));

    $settings->add(new admin_setting_heading(
        'mod_spotplayer/licenseheading',
        get_string('licenseheading', 'mod_spotplayer'),
        get_string('licenseheading_desc', 'mod_spotplayer')
    ));

    $settings->add(new admin_setting_configtext(
        'mod_spotplayer/nametemplate',
        get_string('nametemplate', 'mod_spotplayer'),
        get_string('nametemplate_desc', 'mod_spotplayer'),
        '{firstname} {lastname}',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configtext(
        'mod_spotplayer/watermarktemplate',
        get_string('watermarktemplate', 'mod_spotplayer'),
        get_string('watermarktemplate_desc', 'mod_spotplayer'),
        '{phone2}',
        PARAM_RAW_TRIMMED
    ));
}

$ADMIN->add('modspotplayerfolder', $settings);

$ADMIN->add('modspotplayerfolder', new admin_externalpage(
    'mod_spotplayer_licenses',
    get_string('sitelicenses', 'mod_spotplayer'),
    new moodle_url('/mod/spotplayer/licenses.php'),
    'moodle/site:config',
    $disabled
));

// The settings page has already been added to the folder above.
$settings = null;
