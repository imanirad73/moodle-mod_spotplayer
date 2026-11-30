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
 * Restore steps of mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores the activity record.
 */
class restore_spotplayer_activity_structure_step extends restore_activity_structure_step {
    /**
     * Paths to process.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {
        return $this->prepare_activity_structure([new restore_path_element('spotplayer', '/activity/spotplayer')]);
    }

    /**
     * Insert the activity record.
     *
     * @param array $data Backed-up record.
     */
    protected function process_spotplayer($data) {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/spotplayer/lib.php');

        // A backup file is not checked by the settings form.
        $data = spotplayer_clean_instance_data((object) $data);
        $data->course = $this->get_courseid();
        $data->timemodified = time();
        unset($data->id);

        $newid = $DB->insert_record('spotplayer', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Restore the intro files.
     */
    protected function after_execute() {
        $this->add_related_files('mod_spotplayer', 'intro', null);
    }
}
