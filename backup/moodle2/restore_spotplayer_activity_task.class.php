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
 * Restore task of mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/spotplayer/backup/moodle2/restore_spotplayer_stepslib.php');

/**
 * Restore task: the activity settings.
 */
class restore_spotplayer_activity_task extends restore_activity_task {
    /**
     * No specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Restore the activity record.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_spotplayer_activity_structure_step('spotplayer_structure', 'spotplayer.xml'));
    }

    /**
     * Content with links to decode.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('spotplayer', ['intro'], 'spotplayer')];
    }

    /**
     * Rules to decode links.
     *
     * @return restore_decode_rule[]
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('SPOTPLAYERVIEWBYID', '/mod/spotplayer/view.php?id=$1', 'course_module'),
            new restore_decode_rule('SPOTPLAYERINDEX', '/mod/spotplayer/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Log rules for restoring activity logs.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules() {
        return [
            new restore_log_rule('spotplayer', 'view', 'view.php?id={course_module}', '{spotplayer}'),
        ];
    }

    /**
     * Log rules for restoring course logs.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules_for_course() {
        return [
            new restore_log_rule('spotplayer', 'view all', 'index.php?id={course}', null),
        ];
    }
}
