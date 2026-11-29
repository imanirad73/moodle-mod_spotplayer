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

namespace mod_spotplayer\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

/**
 * Keeps the SpotPlayer web player cookie of this site in sync with SpotPlayer.
 *
 * As documented at https://spotplayer.ir/help/api: the X cookie carries its expiry time in milliseconds,
 * as hexadecimal, in characters 24 to 35. When it has expired, or when the player asks for a refresh,
 * the old value is sent to https://app.spotplayer.ir/ and the value returned in Set-Cookie is stored.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cookie_sync {
    /** @var string SpotPlayer web application URL. */
    public const APP_URL = 'https://app.spotplayer.ir/';

    /** @var string Name of the cookie used by the SpotPlayer web player. */
    public const COOKIE = 'X';

    /** @var int Seconds the cookie is kept by the browser (browsers cap cookies at about 400 days). */
    public const LIFETIME = 400 * DAYSECS;

    /**
     * Whether the cookie must be refreshed from SpotPlayer.
     *
     * @param string $cookie Current cookie value; empty if none.
     * @param int $nowms Current time in milliseconds.
     * @param bool $force True when the player asks for a refresh.
     * @return bool
     */
    public static function needs_refresh(string $cookie, int $nowms, bool $force): bool {
        if ($force || !preg_match('/^[0-9a-f]{36,}$/i', $cookie)) {
            return true;
        }
        return $nowms > hexdec(substr($cookie, 24, 12));
    }

    /**
     * Ask SpotPlayer for a new cookie value.
     *
     * @param string $old Current cookie value; ignored unless hexadecimal.
     * @param \curl|null $curl Curl instance, for tests.
     * @return string|null New cookie value, or null if SpotPlayer did not return one.
     */
    public static function fetch(string $old, ?\curl $curl = null): ?string {
        $curl = $curl ?? new \curl();
        if (preg_match('/^[0-9a-f]+$/i', $old)) {
            $curl->setHeader('Cookie: ' . self::COOKIE . '=' . $old);
        }
        $curl->head(self::APP_URL, ['CURLOPT_TIMEOUT' => 15, 'CURLOPT_CONNECTTIMEOUT' => 10]);
        if ($curl->get_errno()) {
            return null;
        }

        $pattern = '/^Set-Cookie:\s*' . self::COOKIE . '=([0-9a-f]+)\s*(;|$)/i';
        foreach ((array) $curl->get_raw_response() as $line) {
            if (preg_match($pattern, trim((string) $line), $matches)) {
                return $matches[1];
            }
        }
        return null;
    }
}
