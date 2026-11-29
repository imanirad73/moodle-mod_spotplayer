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
 * Cookie sync URL called by the SpotPlayer web player.
 *
 * Refreshes the X cookie from SpotPlayer when it has expired or when the player asks for it (parameter f),
 * as documented at https://spotplayer.ir/help/api. The response has no body.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_spotplayer\local\cookie_sync;

require(__DIR__ . '/../../config.php');

require_login(null, false);

// The player only signals a refresh by sending the parameter; its value is not used.
$force = optional_param('f', null, PARAM_RAW) !== null;
$old = (string) ($_COOKIE[cookie_sync::COOKIE] ?? '');

if (cookie_sync::needs_refresh($old, (int) round(microtime(true) * 1000), $force)) {
    $new = cookie_sync::fetch($old);
    if ($new !== null) {
        setcookie(cookie_sync::COOKIE, $new, [
            'expires' => time() + cookie_sync::LIFETIME,
            'path' => '/',
            'domain' => (string) parse_url($CFG->wwwroot, PHP_URL_HOST),
            'secure' => is_https(),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
}

header('Cache-Control: no-store');
http_response_code(204);
