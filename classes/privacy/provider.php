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

namespace mod_spotplayer\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for mod_spotplayer.
 *
 * A licence belongs to a user and a SpotPlayer course and may be shared by several activities, so
 * licence records are reported in the system context.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the personal data stored and sent by this plugin.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('spotplayer_license', [
            'userid' => 'privacy:metadata:spotplayer_license:userid',
            'spcourseid' => 'privacy:metadata:spotplayer_license:spcourseid',
            'licenseid' => 'privacy:metadata:spotplayer_license:licenseid',
            'licensekey' => 'privacy:metadata:spotplayer_license:licensekey',
            'licenseurl' => 'privacy:metadata:spotplayer_license:licenseurl',
            'name' => 'privacy:metadata:spotplayer_license:name',
            'watermark' => 'privacy:metadata:spotplayer_license:watermark',
            'test' => 'privacy:metadata:spotplayer_license:test',
            'status' => 'privacy:metadata:spotplayer_license:status',
            'lasterror' => 'privacy:metadata:spotplayer_license:lasterror',
            'timecreated' => 'privacy:metadata:spotplayer_license:timecreated',
            'timemodified' => 'privacy:metadata:spotplayer_license:timemodified',
        ], 'privacy:metadata:spotplayer_license');

        $collection->add_external_location_link('spotplayer', [
            'name' => 'privacy:metadata:spotplayer:name',
            'watermark' => 'privacy:metadata:spotplayer:watermark',
            'course' => 'privacy:metadata:spotplayer:course',
            'webplayercookie' => 'privacy:metadata:spotplayer:webplayercookie',
        ], 'privacy:metadata:spotplayer');

        return $collection;
    }

    /**
     * Get the contexts that hold data for a user.
     *
     * @param int $userid The user id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        if ($DB->record_exists('spotplayer_license', ['userid' => $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Get the users who have data in a context.
     *
     * @param userlist $userlist The userlist to fill.
     */
    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {spotplayer_license}', []);
    }

    /**
     * Export the licences of a user.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        if (!self::includes_system_context($contextlist->get_contexts())) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        $records = $DB->get_records('spotplayer_license', ['userid' => $userid], 'timecreated ASC');
        if (!$records) {
            return;
        }

        $licences = [];
        foreach ($records as $record) {
            $licences[] = (object) [
                'spcourseid' => $record->spcourseid,
                'licenseid' => $record->licenseid,
                'licensekey' => $record->licensekey,
                'licenseurl' => $record->licenseurl,
                'name' => $record->name,
                'watermark' => $record->watermark,
                'test' => transform::yesno($record->test),
                'status' => self::status_name((int) $record->status),
                'lasterror' => $record->lasterror,
                'timecreated' => transform::datetime($record->timecreated),
                'timemodified' => transform::datetime($record->timemodified),
            ];
        }

        writer::with_context(\context_system::instance())->export_data(
            [get_string('pluginname', 'mod_spotplayer')],
            (object) ['licences' => $licences]
        );
    }

    /**
     * Delete all licence records in a context.
     *
     * @param \context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->delete_records('spotplayer_license');
        }
    }

    /**
     * Delete the licence records of one user.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        if (self::includes_system_context($contextlist->get_contexts())) {
            $DB->delete_records('spotplayer_license', ['userid' => $contextlist->get_user()->id]);
        }
    }

    /**
     * Delete the licence records of several users.
     *
     * @param approved_userlist $userlist The approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $DB->delete_records_select('spotplayer_license', "userid $insql", $params);
    }

    /**
     * Readable licence status for the export.
     *
     * @param int $status One of the license_manager STATUS_ constants.
     * @return string
     */
    protected static function status_name(int $status): string {
        $names = [
            \mod_spotplayer\local\license_manager::STATUS_ISSUED => 'status_issued',
            \mod_spotplayer\local\license_manager::STATUS_FAILED => 'status_failed',
        ];
        return get_string($names[$status] ?? 'status_pending', 'mod_spotplayer');
    }

    /**
     * Whether the system context is in a list of contexts.
     *
     * @param \context[] $contexts The contexts.
     * @return bool
     */
    protected static function includes_system_context(array $contexts): bool {
        foreach ($contexts as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                return true;
            }
        }
        return false;
    }
}
