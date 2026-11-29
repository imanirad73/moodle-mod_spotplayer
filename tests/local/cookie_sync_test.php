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
 * Tests for the SpotPlayer web player cookie sync.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer\local\cookie_sync
 */
final class cookie_sync_test extends \advanced_testcase {
    /**
     * A cookie value whose characters 24-35 hold the given expiry in milliseconds.
     *
     * @param int $expiryms Expiry time in milliseconds.
     * @return string
     */
    private function cookie(int $expiryms): string {
        return str_repeat('a', 24) . str_pad(dechex($expiryms), 12, '0', STR_PAD_LEFT) . 'ff';
    }

    public function test_needs_refresh(): void {
        $now = 1764400000000;

        $this->assertFalse(cookie_sync::needs_refresh($this->cookie($now + 1000), $now, false));
        $this->assertTrue(cookie_sync::needs_refresh($this->cookie($now - 1), $now, false));
        $this->assertTrue(cookie_sync::needs_refresh($this->cookie($now + 1000), $now, true), 'Player asked to refresh');
        $this->assertTrue(cookie_sync::needs_refresh('', $now, false), 'No cookie yet');
        $this->assertTrue(cookie_sync::needs_refresh('abc', $now, false), 'Too short');
        $this->assertTrue(cookie_sync::needs_refresh(str_repeat('z', 40), $now, false), 'Not hexadecimal');
    }

    /**
     * Build a curl double for a HEAD request.
     *
     * @param array $rawheaders Raw response header lines.
     * @param int $errno Curl error number.
     * @return \curl&\PHPUnit\Framework\MockObject\MockObject
     */
    private function curl_double(array $rawheaders, int $errno = 0) {
        $curl = $this->getMockBuilder(\curl::class)
            ->onlyMethods(['setHeader', 'head', 'get_errno', 'get_raw_response'])
            ->getMock();
        $curl->method('get_errno')->willReturn($errno);
        $curl->method('get_raw_response')->willReturn($rawheaders);
        return $curl;
    }

    public function test_fetch_sends_old_cookie_and_returns_new_one(): void {
        $curl = $this->curl_double([
            'HTTP/2 200',
            'set-cookie: other=1; path=/',
            'Set-Cookie: X=0123abcdef; expires=Wed, 01 Jan 2031 00:00:00 GMT; path=/',
        ]);
        $curl->expects($this->once())->method('setHeader')->with('Cookie: X=00aa11bb');
        $curl->expects($this->once())->method('head')->with('https://app.spotplayer.ir/');

        $this->assertSame('0123abcdef', cookie_sync::fetch('00aa11bb', $curl));
    }

    public function test_fetch_without_valid_old_cookie_sends_none(): void {
        $curl = $this->curl_double(['Set-Cookie: X=beef;']);
        $curl->expects($this->never())->method('setHeader');
        $curl->expects($this->once())->method('head');

        $this->assertSame('beef', cookie_sync::fetch("bad\r\nInjected: 1", $curl));
    }

    public function test_fetch_returns_null_without_cookie_or_on_error(): void {
        $this->assertNull(cookie_sync::fetch('', $this->curl_double(['HTTP/2 200'])));
        $this->assertNull(cookie_sync::fetch('', $this->curl_double(['Set-Cookie: X=<script>;'])));
        $this->assertNull(cookie_sync::fetch('', $this->curl_double(['Set-Cookie: X=beef;'], 7)));
    }
}
