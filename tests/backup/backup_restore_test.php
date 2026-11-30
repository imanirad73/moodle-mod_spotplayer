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

namespace mod_spotplayer\backup;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests for backup and restore of SpotPlayer activities.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_spotplayer_activity_task
 * @covers     \backup_spotplayer_activity_structure_step
 * @covers     \restore_spotplayer_activity_task
 * @covers     \restore_spotplayer_activity_structure_step
 */
final class backup_restore_test extends \advanced_testcase {
    /** @var string[] Activity fields that must survive backup and restore (a duplicate gets a new name). */
    private const FIELDS = [
        'intro', 'introformat', 'spcourseid', 'accesslimit', 'watermarkfield', 'devicelimits',
        'devall', 'devwindows', 'devmacos', 'devlinux', 'devandroid', 'devios', 'devweb', 'webplayer',
    ];

    public function test_duplicate_keeps_settings_and_not_licences(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->create_module('spotplayer', [
            'course' => $course->id,
            'name' => 'Videos',
            'spcourseid' => '5d2ee35bcddc092a304ae5ec',
            'accesslimit' => '1,4-6',
            'watermarkfield' => 'phone2',
            'devicelimits' => 1,
            'devall' => 3,
            'devweb' => 2,
            'webplayer' => 0,
        ]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $generator->create_license(['userid' => $student->id, 'spotplayerid' => $instance->id]);

        $newcm = duplicate_module($course, get_fast_modinfo($course)->get_cm($instance->cmid));

        $original = $DB->get_record('spotplayer', ['id' => $instance->id]);
        $copy = $DB->get_record('spotplayer', ['id' => $newcm->instance]);
        $this->assertNotEquals($original->id, $copy->id);
        foreach (self::FIELDS as $field) {
            $this->assertEquals($original->$field, $copy->$field, $field);
        }
        $this->assertEquals(1, $DB->count_records('spotplayer_license'), 'Licences are not copied');
    }

    public function test_restore_into_new_course(): void {
        global $DB, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $instance = $this->getDataGenerator()->create_module('spotplayer', [
            'course' => $course->id,
            'accesslimit' => '1-8',
            'watermarkfield' => 'phone1',
        ]);

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $newcourse = $this->getDataGenerator()->create_course();
        $rc = new \restore_controller(
            $backupid,
            $newcourse->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_EXISTING_ADDING
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $restored = $DB->get_record('spotplayer', ['course' => $newcourse->id], '*', MUST_EXIST);
        $this->assertSame('1-8', $restored->accesslimit);
        $this->assertSame('phone1', $restored->watermarkfield);
        $this->assertSame($instance->spcourseid, $restored->spcourseid);
    }
}
