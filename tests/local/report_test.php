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

use mod_spotplayer\local\api\client;
use mod_spotplayer\table\activity_licenses;
use mod_spotplayer\table\site_licenses;

/**
 * Tests for the teacher report, the site licence list and issuing licences for other users.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer\table\activity_licenses
 * @covers     \mod_spotplayer\table\site_licenses
 * @covers     \mod_spotplayer\local\license_manager
 */
final class report_test extends \advanced_testcase {
    /** @var string SpotPlayer course of the activity. */
    private const SPCOURSE = '5d2ee35bcddc092a304ae5eb';

    /** @var \stdClass Moodle course. */
    private \stdClass $course;

    /** @var \stdClass Activity instance with cmid. */
    private \stdClass $instance;

    /** @var \context_module Activity context. */
    private \context_module $context;

    /** @var \stdClass[] Students 1 to 3. */
    private array $students = [];

    /** @var \stdClass Teacher. */
    private \stdClass $teacher;

    /** @var \mod_spotplayer_generator Plugin generator. */
    private \mod_spotplayer_generator $generator;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $this->course = $this->getDataGenerator()->create_course();
        $this->instance = $this->getDataGenerator()->create_module('spotplayer', ['course' => $this->course->id]);
        $this->context = \context_module::instance($this->instance->cmid);
        for ($i = 1; $i <= 3; $i++) {
            $this->students[$i] = $this->getDataGenerator()->create_and_enrol($this->course, 'student', [
                'firstname' => 'Student', 'lastname' => (string) $i, 'email' => "s$i@example.com",
            ]);
        }
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
    }

    /**
     * Rows of the teacher table, keyed by user id.
     *
     * @return array
     */
    private function activity_rows(): array {
        $table = new activity_licenses($this->instance, $this->context, false);
        $table->define_baseurl(new \moodle_url('/mod/spotplayer/view.php', ['id' => $this->instance->cmid]));
        $table->setup();
        $table->query_db(100, false);
        $rows = [];
        foreach ($table->rawdata as $row) {
            $rows[$row->id] = $row;
        }
        return $rows;
    }

    public function test_activity_table_lists_students_with_their_licence(): void {
        $this->generator->create_license([
            'userid' => $this->students[1]->id, 'spcourseid' => self::SPCOURSE,
            'licenseid' => '5dcab540796f5d4d48a6570f', 'watermark' => 's1@example.com',
        ]);
        $this->generator->create_license([
            'userid' => $this->students[2]->id, 'spcourseid' => self::SPCOURSE, 'licenseid' => null,
            'status' => license_manager::STATUS_FAILED, 'lasterror' => 'No credit',
        ]);
        // A licence for another SpotPlayer course is not part of this activity.
        $this->generator->create_license(['userid' => $this->students[3]->id, 'spcourseid' => '5d2ee35bcddc092a304ae5ec']);

        $rows = $this->activity_rows();

        $this->assertEqualsCanonicalizing(
            [$this->students[1]->id, $this->students[2]->id, $this->students[3]->id],
            array_keys($rows),
            'Students only, not the teacher'
        );
        $this->assertEquals(license_manager::STATUS_ISSUED, $rows[$this->students[1]->id]->status);
        $this->assertSame('5dcab540796f5d4d48a6570f', $rows[$this->students[1]->id]->licenseid);
        $this->assertEquals(license_manager::STATUS_FAILED, $rows[$this->students[2]->id]->status);
        $this->assertNull($rows[$this->students[3]->id]->licid);
        foreach ($rows as $row) {
            $this->assertObjectNotHasProperty('licensekey', $row, 'Licence keys are never shown to teachers');
        }
    }

    public function test_activity_summary(): void {
        $this->generator->create_license(['userid' => $this->students[1]->id, 'spcourseid' => self::SPCOURSE]);
        $this->generator->create_license([
            'userid' => $this->students[2]->id, 'spcourseid' => self::SPCOURSE, 'licenseid' => null,
            'status' => license_manager::STATUS_FAILED,
        ]);

        $summary = activity_licenses::summary($this->instance, $this->context);

        $this->assertSame(['students' => 3, 'issued' => 1, 'failed' => 1, 'unknown' => 0, 'none' => 1], $summary);
    }

    public function test_panel_url(): void {
        $this->assertSame(
            'https://panel.spotplayer.ir/license/edit/5dcab540796f5d4d48a6570f',
            license_manager::panel_url('5DCAB540796F5D4D48A6570F')
        );
    }

    public function test_issue_for_other_user_requires_eligible_student(): void {
        $client = $this->getMockBuilder(client::class)->disableOriginalConstructor()
            ->onlyMethods(['create_license'])->getMock();
        $client->expects($this->once())->method('create_license')
            ->willReturn(['_id' => '5dcab540796f5d4d48a6570f', 'key' => 'k', 'url' => '/u/']);
        $manager = new license_manager($client);
        $this->setUser($this->teacher);

        $licence = $manager->issue_for($this->instance, $this->context, $this->students[1]->id);
        $this->assertEquals($this->students[1]->id, $licence->userid);

        $outsider = $this->getDataGenerator()->create_user();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_noteligible', 'mod_spotplayer'));
        $manager->issue_for($this->instance, $this->context, $outsider->id);
    }

    /**
     * Rows of the site table, keyed by licence id.
     *
     * @param bool $notenrolled Only licences of users no longer enrolled.
     * @return array
     */
    private function site_rows(bool $notenrolled = false): array {
        $table = new site_licenses($notenrolled);
        $table->define_baseurl(new \moodle_url('/mod/spotplayer/licenses.php'));
        $table->setup();
        $table->query_db(100, false);
        $rows = [];
        foreach ($table->rawdata as $row) {
            $rows[$row->id] = $row;
        }
        return $rows;
    }

    public function test_site_table_lists_all_licences_with_enrolment(): void {
        $active = $this->generator->create_license([
            'userid' => $this->students[1]->id, 'spotplayerid' => $this->instance->id,
        ]);
        $left = $this->generator->create_license([
            'userid' => $this->students[2]->id, 'spotplayerid' => $this->instance->id,
        ]);
        $orphan = $this->generator->create_license(['userid' => $this->students[3]->id, 'spotplayerid' => null]);

        $enrol = enrol_get_plugin('manual');
        $instance = $this->get_manual_enrol_instance();
        $enrol->unenrol_user($instance, $this->students[2]->id);

        $rows = $this->site_rows();
        $this->assertEqualsCanonicalizing([$active->id, $left->id, $orphan->id], array_keys($rows));
        $this->assertEquals(1, $rows[$active->id]->enrolled);
        $this->assertEquals(0, $rows[$left->id]->enrolled);
        $this->assertNull($rows[$orphan->id]->enrolled);
        $this->assertEquals($this->instance->cmid, $rows[$active->id]->cmid);
        $this->assertSame($this->course->fullname, $rows[$active->id]->coursename);

        // Licences that need attention: user no longer enrolled, not linked to an activity, user deleted.
        $this->assertEqualsCanonicalizing([$left->id, $orphan->id], array_keys($this->site_rows(true)));

        delete_user($this->students[1]);
        $rows = $this->site_rows();
        $this->assertArrayHasKey($active->id, $rows, 'Licences of deleted users stay listed');
        $this->assertEquals(1, $rows[$active->id]->userdeleted);
        $this->assertEqualsCanonicalizing([$active->id, $left->id, $orphan->id], array_keys($this->site_rows(true)));
    }

    public function test_activity_table_follows_user_identity_settings(): void {
        $this->setUser($this->teacher);
        set_config('showuseridentity', '');
        $table = new activity_licenses($this->instance, $this->context, false);
        $this->assertNotContains('email', $table->columns ? array_keys($table->columns) : []);

        set_config('showuseridentity', 'email');
        $table = new activity_licenses($this->instance, $this->context, false);
        $this->assertContains('email', array_keys($table->columns));
    }

    /**
     * The manual enrolment instance of the course.
     *
     * @return \stdClass
     */
    private function get_manual_enrol_instance(): \stdClass {
        global $DB;
        return $DB->get_record('enrol', ['courseid' => $this->course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
    }
}
