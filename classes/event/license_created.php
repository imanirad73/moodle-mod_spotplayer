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

namespace mod_spotplayer\event;

/**
 * Triggered when a SpotPlayer licence is created for a user.
 *
 * @property-read array $other {
 *      - string licenseid: SpotPlayer licence id.
 *      - int test: 1 for a SpotPlayer test licence.
 * }
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class license_created extends \core\event\base {
    /**
     * Initialise the event data.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'spotplayer_license';
    }

    /**
     * Localised event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventlicensecreated', 'mod_spotplayer');
    }

    /**
     * Description for the logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' created the SpotPlayer licence '{$this->other['licenseid']}' "
            . "for the user with id '{$this->relateduserid}' in the course module with id '{$this->contextinstanceid}'.";
    }

    /**
     * Link to the activity.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/spotplayer/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Validate the event data.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The \'relateduserid\' must be set.');
        }
        if (!isset($this->other['licenseid'])) {
            throw new \coding_exception('The \'licenseid\' value must be set in other.');
        }
    }

    /**
     * Mapping used when restoring logs.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'spotplayer_license', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of the other fields used when restoring logs.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return ['licenseid' => \core\event\base::NOT_MAPPED, 'test' => \core\event\base::NOT_MAPPED];
    }
}
