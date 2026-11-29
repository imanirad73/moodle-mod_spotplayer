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

/**
 * Tests for the mod_spotplayer lib.php callbacks.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lib_test extends \advanced_testcase {
    /**
     * An instance stores the SpotPlayer course id in lower case and the access limit.
     *
     * @covers ::spotplayer_add_instance
     */
    public function test_add_instance(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->create_module('spotplayer', [
            'course' => $course->id,
            'spcourseid' => '5D2EE35BCDDC092A304AE5EB',
            'accesslimit' => ' 1-5 ',
        ]);

        $record = $DB->get_record('spotplayer', ['id' => $instance->id], '*', MUST_EXIST);
        $this->assertSame('5d2ee35bcddc092a304ae5eb', $record->spcourseid);
        $this->assertSame('1-5', $record->accesslimit);
        $this->assertEquals(1, $record->webplayer);
        $this->assertSame('email', $record->watermarkfield);
        $this->assertEquals(0, $record->devicelimits);
        $this->assertEquals(2, $record->devall);
        $this->assertEquals(1, $record->devweb);
        $this->assertEquals(0, $record->devlinux);
    }

    /**
     * Deleting an instance keeps its licences and unlinks them from the activity.
     *
     * @covers ::spotplayer_delete_instance
     */
    public function test_delete_instance_keeps_licences(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $instance = $this->getDataGenerator()->create_module('spotplayer', ['course' => $course->id]);
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $licence = $generator->create_license(['userid' => $user->id, 'spotplayerid' => $instance->id]);

        course_delete_module($instance->cmid);

        $this->assertFalse($DB->record_exists('spotplayer', ['id' => $instance->id]));
        $record = $DB->get_record('spotplayer_license', ['id' => $licence->id], '*', MUST_EXIST);
        $this->assertNull($record->spotplayerid);
    }

    /**
     * The activity icon is the SpotPlayer logo, shown in its own colours.
     *
     * @covers ::spotplayer_is_branded
     */
    public function test_is_branded(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/spotplayer/lib.php');

        $this->assertTrue(spotplayer_is_branded());
        $this->assertTrue(component_callback('mod_spotplayer', 'is_branded', [], false));
    }

    /**
     * A user can hold only one licence for a SpotPlayer course.
     *
     * @coversNothing
     */
    public function test_one_licence_per_user_and_course(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $generator->create_license(['userid' => $user->id, 'spcourseid' => '5d2ee35bcddc092a304ae5eb']);
        $generator->create_license(['userid' => $user->id, 'spcourseid' => '5d2ee35bcddc092a304ae5ec']);

        $this->expectException(\dml_write_exception::class);
        $generator->create_license(['userid' => $user->id, 'spcourseid' => '5d2ee35bcddc092a304ae5eb']);
    }
}
