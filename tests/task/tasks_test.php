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

namespace mod_spotplayer\task;

use mod_spotplayer\local\api\api_exception;
use mod_spotplayer\local\api\client;
use mod_spotplayer\local\license_manager;

/**
 * Tests for the background tasks: bulk licence creation and access limit updates.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer\task\issue_licenses
 * @covers     \mod_spotplayer\task\update_access_limit
 * @covers     ::spotplayer_update_instance
 */
final class tasks_test extends \advanced_testcase {
    /** @var string SpotPlayer course of the activity. */
    private const SPCOURSE = '5d2ee35bcddc092a304ae5eb';

    /** @var \stdClass Moodle course. */
    private \stdClass $course;

    /** @var \stdClass Activity instance with cmid. */
    private \stdClass $instance;

    /** @var \stdClass[] Students 1 to 3. */
    private array $students = [];

    /** @var \mod_spotplayer_generator Plugin generator. */
    private \mod_spotplayer_generator $generator;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $this->course = $this->getDataGenerator()->create_course();
        $this->instance = $this->getDataGenerator()->create_module('spotplayer', [
            'course' => $this->course->id,
            'accesslimit' => '1-3',
        ]);
        for ($i = 1; $i <= 3; $i++) {
            $this->students[$i] = $this->getDataGenerator()->create_and_enrol($this->course, 'student', [
                'email' => "s$i@example.com",
            ]);
        }
        $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
    }

    /**
     * A client double.
     *
     * @return client&\PHPUnit\Framework\MockObject\MockObject
     */
    private function client_double() {
        return $this->getMockBuilder(client::class)->disableOriginalConstructor()
            ->onlyMethods(['create_license', 'update_license', 'get_license'])->getMock();
    }

    /**
     * Run a task with a client double, capturing its output.
     *
     * @param \core\task\adhoc_task $task Task of a class that uses client_aware.
     * @param client $client Client double.
     * @return string Task output.
     */
    private function run_task(\core\task\adhoc_task $task, client $client): string {
        $task->set_client($client);
        ob_start();
        try {
            $task->execute();
        } finally {
            $output = ob_get_clean();
        }
        return $output;
    }

    public function test_issue_licenses_creates_missing_licences(): void {
        global $DB;

        $this->generator->create_license(['userid' => $this->students[1]->id, 'spcourseid' => self::SPCOURSE]);
        $this->generator->create_license([
            'userid' => $this->students[2]->id, 'spcourseid' => self::SPCOURSE, 'licenseid' => null,
            'status' => license_manager::STATUS_FAILED,
        ]);

        $client = $this->client_double();
        $client->expects($this->exactly(2))->method('create_license')
            ->willReturnCallback(fn() => ['_id' => bin2hex(random_bytes(12)), 'key' => 'k', 'url' => '/u/']);

        $task = new issue_licenses();
        $task->set_custom_data(['cmid' => $this->instance->cmid]);
        $this->run_task($task, $client);

        foreach ($this->students as $student) {
            $this->assertEquals(license_manager::STATUS_ISSUED, $DB->get_field('spotplayer_license', 'status', [
                'userid' => $student->id, 'spcourseid' => self::SPCOURSE,
            ]));
        }
    }

    public function test_issue_licenses_continues_after_a_failure(): void {
        global $DB;

        $client = $this->client_double();
        $client->expects($this->exactly(3))->method('create_license')
            ->willReturnOnConsecutiveCalls(
                $this->throwException(new api_exception('error_api', 'No credit')),
                ['_id' => '5dcab540796f5d4d48a65702', 'key' => 'k', 'url' => '/u/'],
                ['_id' => '5dcab540796f5d4d48a65703', 'key' => 'k', 'url' => '/u/']
            );

        $task = new issue_licenses();
        $task->set_custom_data(['cmid' => $this->instance->cmid]);
        $output = $this->run_task($task, $client);

        $this->assertStringContainsString('No credit', $output);
        $this->assertEquals(1, $DB->count_records('spotplayer_license', ['status' => license_manager::STATUS_FAILED]));
        $this->assertEquals(2, $DB->count_records('spotplayer_license', ['status' => license_manager::STATUS_ISSUED]));
    }

    public function test_issue_licenses_skips_unknown_licences_and_students_without_access(): void {
        global $DB;

        $this->generator->create_license([
            'userid' => $this->students[1]->id, 'spcourseid' => self::SPCOURSE, 'licenseid' => null,
            'status' => license_manager::STATUS_UNKNOWN,
        ]);
        $client = $this->client_double();
        $client->expects($this->exactly(2))->method('create_license')
            ->willReturnCallback(fn() => ['_id' => bin2hex(random_bytes(12)), 'key' => 'k', 'url' => '/u/']);

        $task = new issue_licenses();
        $task->set_custom_data(['cmid' => $this->instance->cmid]);
        $this->run_task($task, $client);
        $this->assertEquals(
            license_manager::STATUS_UNKNOWN,
            $DB->get_field('spotplayer_license', 'status', ['userid' => $this->students[1]->id])
        );

        // Nobody can open a hidden activity, so nobody gets a licence.
        $hidden = $this->getDataGenerator()->create_module('spotplayer', [
            'course' => $this->course->id, 'spcourseid' => '5d2ee35bcddc092a304ae5ec', 'visible' => 0,
        ]);
        $client = $this->client_double();
        $client->expects($this->never())->method('create_license');
        $task = new issue_licenses();
        $task->set_custom_data(['cmid' => $hidden->cmid]);
        $this->run_task($task, $client);
    }

    public function test_issue_licenses_for_deleted_activity_does_nothing(): void {
        $client = $this->client_double();
        $client->expects($this->never())->method('create_license');

        $task = new issue_licenses();
        $task->set_custom_data(['cmid' => $this->instance->cmid]);
        course_delete_module($this->instance->cmid);
        $this->run_task($task, $client);
    }

    public function test_update_access_limit_edits_issued_licences_of_the_activity(): void {
        $other = $this->getDataGenerator()->create_module('spotplayer', ['course' => $this->course->id]);
        $first = $this->generator->create_license([
            'userid' => $this->students[1]->id, 'spotplayerid' => $this->instance->id, 'spcourseid' => self::SPCOURSE,
        ]);
        $second = $this->generator->create_license([
            'userid' => $this->students[2]->id, 'spotplayerid' => $this->instance->id, 'spcourseid' => self::SPCOURSE,
        ]);
        $this->generator->create_license([
            'userid' => $this->students[3]->id, 'spotplayerid' => $this->instance->id, 'licenseid' => null,
            'status' => license_manager::STATUS_FAILED, 'spcourseid' => self::SPCOURSE,
        ]);
        $this->generator->create_license([
            'userid' => $this->students[3]->id, 'spotplayerid' => $other->id, 'spcourseid' => '5d2ee35bcddc092a304ae5ec',
        ]);

        $client = $this->client_double();
        $sent = [];
        $client->expects($this->exactly(2))->method('update_license')
            ->willReturnCallback(function (string $licenseid, array $changes) use (&$sent) {
                $sent[$licenseid] = $changes;
                return ['_id' => $licenseid];
            });

        $task = new update_access_limit();
        $task->set_custom_data(['spotplayerid' => $this->instance->id]);
        $this->run_task($task, $client);

        $expected = ['data' => ['limit' => [self::SPCOURSE => '1-3']]];
        $this->assertEquals([$first->licenseid => $expected, $second->licenseid => $expected], $sent);
    }

    public function test_update_access_limit_retries_when_a_licence_fails(): void {
        $this->generator->create_license(['userid' => $this->students[1]->id, 'spotplayerid' => $this->instance->id]);

        $client = $this->client_double();
        $client->method('update_license')->willThrowException(new api_exception('error_apiconnection'));

        $task = new update_access_limit();
        $task->set_custom_data(['spotplayerid' => $this->instance->id]);

        $this->expectException(\moodle_exception::class);
        $this->run_task($task, $client);
    }

    public function test_changing_access_limit_queues_update(): void {
        global $DB;

        $cm = get_coursemodule_from_instance('spotplayer', $this->instance->id);
        $data = (object) [
            'instance' => $this->instance->id,
            'coursemodule' => $cm->id,
            'spcourseid' => self::SPCOURSE,
            'accesslimit' => '1-3',
            'name' => 'SpotPlayer',
        ];

        spotplayer_update_instance(clone $data);
        $this->assertEmpty(\core\task\manager::get_adhoc_tasks(update_access_limit::class), 'Unchanged limit');

        $data->accesslimit = '1-10';
        spotplayer_update_instance(clone $data);
        $tasks = \core\task\manager::get_adhoc_tasks(update_access_limit::class);
        $this->assertCount(1, $tasks);
        $this->assertEquals($this->instance->id, reset($tasks)->get_custom_data()->spotplayerid);
        $this->assertSame('1-10', $DB->get_field('spotplayer', 'accesslimit', ['id' => $this->instance->id]));
    }
}
