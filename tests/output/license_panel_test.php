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

namespace mod_spotplayer\output;

use mod_spotplayer\local\license_manager;

/**
 * Tests for the student licence panel.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer\output\license_panel
 */
final class license_panel_test extends \advanced_testcase {
    /** @var \stdClass Activity instance. */
    private \stdClass $instance;

    /** @var \cm_info Course module. */
    private \cm_info $cm;

    /** @var \stdClass Student. */
    private \stdClass $student;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $this->instance = $this->getDataGenerator()->create_module('spotplayer', ['course' => $course->id]);
        $this->cm = get_fast_modinfo($course)->get_cm($this->instance->cmid);
        $this->student = $this->getDataGenerator()->create_and_enrol($course, 'student', ['email' => 'ali@example.com']);
    }

    /**
     * Export the panel for the template.
     *
     * @param \stdClass|null $licence Licence record.
     * @return array
     */
    private function export(?\stdClass $licence): array {
        global $PAGE;
        $panel = new license_panel($this->instance, $this->cm, $this->student->id, $licence);
        return $panel->export_for_template($PAGE->get_renderer('core'));
    }

    public function test_without_licence(): void {
        $data = $this->export(null);

        $this->assertTrue($data['canrequest']);
        $this->assertFalse($data['issued']);
        $this->assertFalse($data['failed']);
        $this->assertSame('ali@example.com', $data['watermarkvalue']);
        $this->assertSame(get_string('watermarkfield_email', 'mod_spotplayer'), $data['watermarkfieldname']);
        $this->assertSame(sesskey(), $data['sesskey']);
        $this->assertStringContainsString('/mod/spotplayer/view.php?id=' . $this->cm->id, $data['actionurl']);
        $this->assertArrayNotHasKey('licensekey', $data);
    }

    public function test_without_watermark_value(): void {
        global $DB;
        $DB->set_field('user', 'email', '', ['id' => $this->student->id]);

        $data = $this->export(null);

        $this->assertFalse($data['canrequest']);
        $this->assertSame('', $data['watermarkvalue']);
    }

    public function test_issued_licence(): void {
        set_config('domain', 'app.example.com', 'mod_spotplayer');
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $licence = $generator->create_license([
            'userid' => $this->student->id,
            'licenseid' => '5dcab540796f5d4d48a6570f',
            'licensekey' => '0001abcdef',
            'test' => 1,
        ]);

        $data = $this->export($licence);

        $this->assertTrue($data['issued']);
        $this->assertFalse($data['canrequest']);
        $this->assertSame('0001abcdef', $data['licensekey']);
        $this->assertTrue($data['test']);
        $this->assertTrue($data['webplayer']);
        $this->assertSame('https://app.example.com/player/?f=js&l=5dcab540796f5d4d48a6570f', $data['appsurl']);
        $this->assertSame('https://app.example.com/assets/js/app-api.js', $data['playerscript']);
        $this->assertStringContainsString('/mod/spotplayer/x.php', $data['cookieurl']);
        $this->assertSame('5d2ee35bcddc092a304ae5eb', $data['spcourseid']);
    }

    public function test_issued_licence_without_web_player(): void {
        global $DB;
        $DB->set_field('spotplayer', 'webplayer', 0, ['id' => $this->instance->id]);
        $this->instance->webplayer = 0;
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $licence = $generator->create_license(['userid' => $this->student->id]);

        $data = $this->export($licence);

        $this->assertTrue($data['issued']);
        $this->assertFalse($data['webplayer']);
        $this->assertSame('https://app.spotplayer.ir/player/?f=js&l=' . $licence->licenseid, $data['appsurl']);
    }

    public function test_failed_licence(): void {
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $licence = $generator->create_license([
            'userid' => $this->student->id,
            'licenseid' => null,
            'licensekey' => null,
            'status' => license_manager::STATUS_FAILED,
            'lasterror' => 'No credit',
        ]);

        $data = $this->export($licence);

        $this->assertTrue($data['failed']);
        $this->assertTrue($data['canrequest']);
        $this->assertFalse($data['issued']);
        $this->assertSame('No credit', $data['lasterror']);
        $this->assertArrayNotHasKey('licensekey', $data);
    }

    public function test_template_renders(): void {
        global $PAGE;
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $licence = $generator->create_license(['userid' => $this->student->id, 'licensekey' => '0001abcdef']);

        $renderer = $PAGE->get_renderer('core');
        $html = $renderer->render(new license_panel($this->instance, $this->cm, $this->student->id, null));
        $this->assertStringContainsString('name="sesskey"', $html);
        $this->assertStringContainsString('ali@example.com', $html);

        $html = $renderer->render(new license_panel($this->instance, $this->cm, $this->student->id, $licence));
        $this->assertStringContainsString('0001abcdef', $html);
        $this->assertStringContainsString('data-action="copytoclipboard"', $html);
        $this->assertStringNotContainsString('name="sesskey"', $html);
    }
}
