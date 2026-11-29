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

namespace mod_spotplayer;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/spotplayer/mod_form.php');

/**
 * Tests for the activity settings form validation.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer_mod_form
 */
final class mod_form_test extends \advanced_testcase {
    /**
     * Validate SpotPlayer fields.
     *
     * @param array $fields Submitted SpotPlayer fields, merged into valid defaults.
     * @return array Errors keyed by element name.
     */
    private function validate(array $fields): array {
        return \mod_spotplayer_mod_form::validate_spotplayer_fields(array_merge([
            'spcourseid' => '5d2ee35bcddc092a304ae5eb',
            'accesslimit' => '0-',
            'watermarkfield' => 'email',
            'webplayer' => 1,
            'devicelimits' => 0,
        ], \mod_spotplayer_mod_form::DEVICE_DEFAULTS, $fields));
    }

    public function test_valid_defaults(): void {
        $this->assertSame([], $this->validate([]));
        $this->assertSame([], $this->validate(['devicelimits' => 1]));
    }

    public function test_course_id_and_access_limit(): void {
        $errors = $this->validate(['spcourseid' => 'xyz', 'accesslimit' => '1-a']);
        $this->assertArrayHasKey('spcourseid', $errors);
        $this->assertArrayHasKey('accesslimit', $errors);
    }

    public function test_device_limits_are_checked_only_when_enabled(): void {
        $this->assertSame([], $this->validate(['devall' => 0, 'devweb' => 100]));

        $errors = $this->validate(['devicelimits' => 1, 'devall' => 0, 'devwindows' => 100]);
        $this->assertArrayHasKey('devall', $errors);
        $this->assertArrayHasKey('devwindows', $errors);
        $this->assertArrayNotHasKey('devmacos', $errors);
    }

    public function test_web_player_needs_a_web_device(): void {
        $errors = $this->validate(['devicelimits' => 1, 'devweb' => 0]);
        $this->assertSame(get_string('error_webdevice', 'mod_spotplayer'), $errors['devweb']);

        $this->assertSame([], $this->validate(['devicelimits' => 1, 'devweb' => 0, 'webplayer' => 0]));
    }
}
