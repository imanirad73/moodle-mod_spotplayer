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
 * Library of functions for mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Report which Moodle features this module supports.
 *
 * @param string $feature FEATURE_xx constant.
 * @return mixed True or false if the feature is (not) supported, a string for FEATURE_MOD_PURPOSE, null if unknown.
 */
function spotplayer_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_GRADE_OUTCOMES:
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        default:
            return null;
    }
}

/**
 * The activity icon is the SpotPlayer logo, so it is shown in its own colours.
 *
 * @return bool
 */
function spotplayer_is_branded(): bool {
    return true;
}

/**
 * Make activity data safe to store when it did not come through the settings form, e.g. from a backup.
 *
 * Invalid values fall back to defaults; an invalid SpotPlayer course id becomes empty, so the activity cannot
 * issue licences until a teacher sets a valid one.
 *
 * @param stdClass $data Activity data.
 * @return stdClass The same object, cleaned.
 */
function spotplayer_clean_instance_data(stdClass $data): stdClass {
    $manager = \mod_spotplayer\local\license_manager::class;

    $spcourseid = core_text::strtolower(trim((string) ($data->spcourseid ?? '')));
    $data->spcourseid = preg_match(\mod_spotplayer\local\api\client::ID_PATTERN, $spcourseid) ? $spcourseid : '';

    $accesslimit = trim((string) ($data->accesslimit ?? ''));
    $valid = preg_match($manager::ACCESSLIMIT_PATTERN, $accesslimit) && core_text::strlen($accesslimit) <= 255;
    $data->accesslimit = $valid ? $accesslimit : '0-';

    if (!in_array($data->watermarkfield ?? null, $manager::WATERMARK_FIELDS, true)) {
        $data->watermarkfield = $manager::WATERMARK_FIELDS[0];
    }

    $data->devicelimits = empty($data->devicelimits) ? 0 : 1;
    foreach ($manager::DEVICE_DEFAULTS as $field => $default) {
        $value = isset($data->$field) ? (int) $data->$field : $default;
        $data->$field = max($field === 'devall' ? 1 : 0, min($manager::DEVICE_MAX, $value));
    }
    $data->webplayer = empty($data->webplayer) ? 0 : 1;

    return $data;
}

/**
 * Add a new SpotPlayer activity instance.
 *
 * @param stdClass $data Form data from mod_form.
 * @param mod_spotplayer_mod_form|null $mform The form.
 * @return int The new instance id.
 */
function spotplayer_add_instance(stdClass $data, $mform = null) {
    global $DB;

    $data->spcourseid = core_text::strtolower(trim($data->spcourseid));
    $data->accesslimit = trim($data->accesslimit);
    $data->timecreated = time();
    $data->timemodified = $data->timecreated;

    return $DB->insert_record('spotplayer', $data);
}

/**
 * Update an existing SpotPlayer activity instance.
 *
 * @param stdClass $data Form data from mod_form.
 * @param mod_spotplayer_mod_form|null $mform The form.
 * @return bool
 */
function spotplayer_update_instance(stdClass $data, $mform = null) {
    global $DB;

    $data->id = $data->instance;
    $data->spcourseid = core_text::strtolower(trim($data->spcourseid));
    $data->accesslimit = trim($data->accesslimit);
    $data->timemodified = time();

    $oldlimit = $DB->get_field('spotplayer', 'accesslimit', ['id' => $data->id], MUST_EXIST);
    $DB->update_record('spotplayer', $data);

    // Send a changed access limit to the licences this activity issued.
    if ($oldlimit !== $data->accesslimit) {
        $task = new \mod_spotplayer\task\update_access_limit();
        $task->set_custom_data(['spotplayerid' => (int) $data->id]);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    return true;
}

/**
 * Delete a SpotPlayer activity instance.
 *
 * Licences are not deleted: a licence belongs to a user and a SpotPlayer course, and SpotPlayer
 * offers no API to revoke it. The records stay in the site licence list, unlinked from the activity.
 *
 * @param int $id Instance id.
 * @return bool
 */
function spotplayer_delete_instance($id) {
    global $DB;

    if (!$DB->record_exists('spotplayer', ['id' => $id])) {
        return false;
    }

    $DB->set_field('spotplayer_license', 'spotplayerid', null, ['spotplayerid' => $id]);
    $DB->delete_records('spotplayer', ['id' => $id]);

    return true;
}
