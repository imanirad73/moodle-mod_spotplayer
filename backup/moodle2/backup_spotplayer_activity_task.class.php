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
 * Backup task of mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/spotplayer/backup/moodle2/backup_spotplayer_stepslib.php');

/**
 * Backup task: the activity settings only.
 *
 * Licences belong to a user and a SpotPlayer course, not to an activity, so they are not backed up.
 */
class backup_spotplayer_activity_task extends backup_activity_task {
    /**
     * No specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Back up the activity record.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_spotplayer_activity_structure_step('spotplayer_structure', 'spotplayer.xml'));
    }

    /**
     * Encode links to the activity so they can be restored.
     *
     * @param string $content Content with links.
     * @return string Content with encoded links.
     */
    public static function encode_content_links($content) {
        global $CFG;

        $base = preg_quote($CFG->wwwroot, '/');
        $content = preg_replace('/(' . $base . '\/mod\/spotplayer\/index.php\?id\=)([0-9]+)/', '$@SPOTPLAYERINDEX*$2@$', $content);
        return preg_replace('/(' . $base . '\/mod\/spotplayer\/view.php\?id\=)([0-9]+)/', '$@SPOTPLAYERVIEWBYID*$2@$', $content);
    }
}
