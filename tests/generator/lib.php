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
 * Test data generator for mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Test data generator for mod_spotplayer.
 */
class mod_spotplayer_generator extends testing_module_generator {
    /**
     * Create a SpotPlayer activity.
     *
     * @param array|stdClass|null $record Instance fields.
     * @param array|null $options Course module options.
     * @return stdClass The instance record with cmid.
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (object) (array) $record;
        $defaults = [
            'spcourseid' => '5d2ee35bcddc092a304ae5eb',
            'accesslimit' => '0-',
            'webplayer' => 1,
        ];
        foreach ($defaults as $field => $value) {
            if (!isset($record->$field)) {
                $record->$field = $value;
            }
        }
        return parent::create_instance($record, (array) $options);
    }

    /**
     * Create a licence record directly in the database.
     *
     * @param array $record Licence fields; userid is required.
     * @return stdClass The licence record.
     */
    public function create_license(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object) array_merge([
            'spcourseid' => '5d2ee35bcddc092a304ae5eb',
            'spotplayerid' => null,
            'licenseid' => bin2hex(random_bytes(12)),
            'licensekey' => bin2hex(random_bytes(40)),
            'licenseurl' => '/' . bin2hex(random_bytes(12)) . '/',
            'name' => 'Test user',
            'watermark' => '09120000000',
            'test' => 0,
            'status' => 1,
            'lasterror' => null,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('spotplayer_license', $record);
        return $record;
    }
}
