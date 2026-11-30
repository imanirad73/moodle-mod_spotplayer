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
require_once($CFG->dirroot . '/mod/spotplayer/lib.php');

/**
 * Tests for the activity settings form validation.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer_mod_form
 * @covers     ::spotplayer_clean_instance_data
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

    public function test_spotplayer_course_cannot_change_once_licences_exist(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->create_module('spotplayer', ['course' => $course->id]);
        $data = ['spcourseid' => '5d2ee35bcddc092a304ae5ec', 'accesslimit' => '0-', 'devicelimits' => 0];

        $this->assertSame([], \mod_spotplayer_mod_form::validate_spotplayer_fields($data, (int) $instance->id));

        $user = $this->getDataGenerator()->create_user();
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $generator->create_license(['userid' => $user->id, 'spotplayerid' => $instance->id]);

        $errors = \mod_spotplayer_mod_form::validate_spotplayer_fields($data, (int) $instance->id);
        $this->assertSame(get_string('error_spcourselocked', 'mod_spotplayer'), $errors['spcourseid']);

        $data['spcourseid'] = strtoupper($instance->spcourseid);
        $this->assertSame([], \mod_spotplayer_mod_form::validate_spotplayer_fields($data, (int) $instance->id));
    }

    public function test_access_limit_length(): void {
        $errors = $this->validate(['accesslimit' => str_repeat('1,', 130) . '2']);
        $this->assertArrayHasKey('accesslimit', $errors);
    }

    public function test_clean_restored_data(): void {
        $clean = spotplayer_clean_instance_data((object) [
            'spcourseid' => '../etc', 'accesslimit' => 'all', 'watermarkfield' => 'password',
            'devicelimits' => 1, 'devall' => 0, 'devwindows' => 120, 'devweb' => -1, 'webplayer' => 7,
        ]);
        $this->assertSame('', $clean->spcourseid);
        $this->assertSame('0-', $clean->accesslimit);
        $this->assertSame('email', $clean->watermarkfield);
        $this->assertSame(1, $clean->devall);
        $this->assertSame(99, $clean->devwindows);
        $this->assertSame(0, $clean->devweb);
        $this->assertSame(1, $clean->webplayer);

        $valid = spotplayer_clean_instance_data((object) ['spcourseid' => '5D2EE35BCDDC092A304AE5EB', 'accesslimit' => '1-5']);
        $this->assertSame('5d2ee35bcddc092a304ae5eb', $valid->spcourseid);
        $this->assertSame('1-5', $valid->accesslimit);
    }

    public function test_web_player_needs_a_web_device(): void {
        $errors = $this->validate(['devicelimits' => 1, 'devweb' => 0]);
        $this->assertSame(get_string('error_webdevice', 'mod_spotplayer'), $errors['devweb']);

        $this->assertSame([], $this->validate(['devicelimits' => 1, 'devweb' => 0, 'webplayer' => 0]));
    }
}
