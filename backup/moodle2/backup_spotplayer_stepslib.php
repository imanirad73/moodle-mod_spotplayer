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
 * Backup steps of mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Structure of the backed-up activity.
 */
class backup_spotplayer_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the structure: the activity record and its intro files.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $spotplayer = new backup_nested_element('spotplayer', ['id'], [
            'name', 'intro', 'introformat', 'spcourseid', 'accesslimit', 'watermarkfield', 'devicelimits',
            'devall', 'devwindows', 'devmacos', 'devlinux', 'devandroid', 'devios', 'devweb', 'webplayer',
            'timecreated', 'timemodified',
        ]);

        $spotplayer->set_source_table('spotplayer', ['id' => backup::VAR_ACTIVITYID]);
        $spotplayer->annotate_files('mod_spotplayer', 'intro', null);

        return $this->prepare_activity_structure($spotplayer);
    }
}
