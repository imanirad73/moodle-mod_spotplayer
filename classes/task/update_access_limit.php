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

use mod_spotplayer\local\api\api_exception;
use mod_spotplayer\local\license_manager;

/**
 * Sends the access limit of an activity to the licences it issued, after the limit was changed.
 *
 * Uses the documented licence edit call, which only changes the fields sent. Custom data: spotplayerid.
 * If a licence cannot be updated, the task fails at the end and Moodle runs it again later.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_access_limit extends \core\task\adhoc_task {
    use client_aware;

    /**
     * Name shown in the task logs.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_updateaccesslimit', 'mod_spotplayer');
    }

    /**
     * Update the licences.
     */
    public function execute() {
        global $DB;

        $spotplayerid = (int) $this->get_custom_data()->spotplayerid;
        $spotplayer = $DB->get_record('spotplayer', ['id' => $spotplayerid]);
        if (!$spotplayer) {
            mtrace("SpotPlayer activity instance {$spotplayerid} no longer exists.");
            return;
        }

        $licences = $DB->get_records_select(
            'spotplayer_license',
            'spotplayerid = :spotplayerid AND status = :issued AND licenseid IS NOT NULL',
            ['spotplayerid' => $spotplayerid, 'issued' => license_manager::STATUS_ISSUED],
            'id'
        );

        $client = $this->get_client();
        $failed = 0;
        foreach ($licences as $licence) {
            $changes = ['data' => ['limit' => [$licence->spcourseid => (string) $spotplayer->accesslimit]]];
            try {
                $client->update_license($licence->licenseid, $changes);
            } catch (api_exception $e) {
                $failed++;
                mtrace("Licence {$licence->licenseid}: " . $e->getMessage());
            }
        }

        mtrace('Updated ' . (count($licences) - $failed) . ' of ' . count($licences) . " SpotPlayer licences.");
        if ($failed) {
            throw new \moodle_exception('error_updateaccesslimit', 'mod_spotplayer', '', $failed);
        }
    }
}
