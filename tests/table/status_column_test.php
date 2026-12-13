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

namespace mod_spotplayer\table;

use mod_spotplayer\local\license_manager;

/**
 * Tests for the shared status and SpotPlayer panel columns.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer\table\status_column
 */
final class status_column_test extends \advanced_testcase {
    public function test_panel_link_label_is_one_translatable_string(): void {
        $row = (object) ['licenseid' => '5dcab540796f5d4d48a6570f'];

        $html = status_column::panel_link($row, false, 'Sara Ahmadi');

        $label = get_string(
            'newwindowlabel',
            'mod_spotplayer',
            get_string('openinpanelfor', 'mod_spotplayer', 'Sara Ahmadi')
        );
        $this->assertStringContainsString('aria-label="' . s($label) . '"', $html);
        $this->assertStringContainsString('href="https://panel.spotplayer.ir/license/edit/5dcab540796f5d4d48a6570f"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
    }

    public function test_panel_link_in_download_and_without_licence(): void {
        $row = (object) ['licenseid' => '5dcab540796f5d4d48a6570f'];
        $this->assertSame(
            'https://panel.spotplayer.ir/license/edit/5dcab540796f5d4d48a6570f',
            status_column::panel_link($row, true)
        );
        $this->assertSame('', status_column::panel_link((object) ['licenseid' => null], false));
        $this->assertSame('', status_column::panel_link((object) ['licenseid' => 'not-an-id'], false));
    }

    public function test_format(): void {
        $this->assertSame(get_string('status_none', 'mod_spotplayer'), status_column::format((object) ['status' => null], true));
        $issuedtest = (object) ['status' => license_manager::STATUS_ISSUED, 'test' => 1];
        $this->assertSame(get_string('status_issued_test', 'mod_spotplayer'), status_column::format($issuedtest, true));
        $failed = (object) ['status' => license_manager::STATUS_FAILED, 'lasterror' => 'No credit'];
        $this->assertSame(
            get_string(
                'status_witherror',
                'mod_spotplayer',
                (object) ['status' => get_string('status_failed', 'mod_spotplayer'), 'error' => 'No credit']
            ),
            status_column::format($failed, true)
        );
    }
}
