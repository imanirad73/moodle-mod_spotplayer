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
 * Behat data generator for mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Behat data generator: lets scenarios create licence records without calling SpotPlayer.
 */
class behat_mod_spotplayer_generator extends behat_generator_base {
    /**
     * Entities that scenarios can create, e.g. Given the following "mod_spotplayer > licenses" exist.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'licenses' => [
                'singular' => 'license',
                'datagenerator' => 'license',
                'required' => ['user'],
                'switchids' => ['user' => 'userid'],
            ],
        ];
    }
}
