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

namespace mod_spotplayer\task;

use mod_spotplayer\local\license_manager;

/**
 * Creates the licences of all students of an activity who do not have one yet.
 *
 * Queued by a teacher from the licence list. Custom data: cmid. A failure for one student is recorded on
 * their licence and does not stop the others; the teacher can retry from the list.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issue_licenses extends \core\task\adhoc_task {
    use client_aware;

    /**
     * Name shown in the task logs.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_issuelicenses', 'mod_spotplayer');
    }

    /**
     * Whether a task for this activity is waiting to run.
     *
     * @param int $cmid Course module id.
     * @return bool
     */
    public static function is_queued(int $cmid): bool {
        foreach (\core\task\manager::get_adhoc_tasks(self::class) as $task) {
            if ((int) ($task->get_custom_data()->cmid ?? 0) === $cmid) {
                return true;
            }
        }
        return false;
    }

    /**
     * Create the missing licences.
     */
    public function execute() {
        global $DB;

        $cmid = (int) $this->get_custom_data()->cmid;
        $cm = get_coursemodule_from_id('spotplayer', $cmid);
        if (!$cm) {
            mtrace("SpotPlayer activity {$cmid} no longer exists.");
            return;
        }
        $spotplayer = $DB->get_record('spotplayer', ['id' => $cm->instance], '*', MUST_EXIST);
        $spotplayer->cmid = $cm->id;
        $context = \context_module::instance($cm->id);

        [$enrolsql, $params] = get_enrolled_sql($context, 'mod/spotplayer:getlicense', 0, true);
        $params['spcourseid'] = \core_text::strtolower($spotplayer->spcourseid);
        // Unclear outcomes are left to staff: SpotPlayer may already have created those licences.
        $params['failed'] = license_manager::STATUS_FAILED;
        $userids = $DB->get_fieldset_sql("SELECT u.id
                                            FROM {user} u
                                            JOIN ({$enrolsql}) je ON je.id = u.id
                                       LEFT JOIN {spotplayer_license} l ON l.userid = u.id AND l.spcourseid = :spcourseid
                                           WHERE u.deleted = 0 AND (l.id IS NULL OR l.status = :failed)
                                        ORDER BY u.id", $params);

        $cminfo = get_fast_modinfo($cm->course)->get_cm($cm->id);
        $manager = new license_manager($this->get_client());
        $created = 0;
        foreach ($userids as $userid) {
            if (!license_manager::is_eligible($cminfo, (int) $userid)) {
                continue;
            }
            try {
                $manager->issue($spotplayer, (int) $userid);
                $created++;
            } catch (\moodle_exception $e) {
                mtrace("User {$userid}: " . $e->getMessage());
            }
        }
        mtrace("Created {$created} of " . count($userids) . " SpotPlayer licences for activity {$cmid}.");
    }
}
