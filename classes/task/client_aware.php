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

use mod_spotplayer\local\api\client;

/**
 * Gives a task the SpotPlayer API client, replaceable in tests.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait client_aware {
    /** @var client|null Client set for tests; null to use the plugin settings. */
    private ?client $client = null;

    /**
     * Use this client instead of one built from the plugin settings.
     *
     * @param client $client The client.
     */
    public function set_client(client $client): void {
        $this->client = $client;
    }

    /**
     * The API client.
     *
     * @return client
     * @throws \mod_spotplayer\local\api\api_exception If no API key is set.
     */
    protected function get_client(): client {
        return $this->client ?? client::from_config();
    }
}
