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

use mod_spotplayer\local\api\api_exception;
use mod_spotplayer\local\api\client;

/**
 * Tests for the licence manager.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer\local\license_manager
 * @covers     \mod_spotplayer\event\license_created
 */
final class license_manager_test extends \advanced_testcase {
    /** @var string SpotPlayer course id used by the default generator. */
    private const SPCOURSE = '5d2ee35bcddc092a304ae5eb';

    /** @var string A SpotPlayer licence id. */
    private const LICENSEID = '5dcab540796f5d4d48a6570f';

    /** @var \stdClass Moodle course. */
    private \stdClass $course;

    /** @var \stdClass SpotPlayer activity instance (with cmid). */
    private \stdClass $instance;

    /** @var \stdClass Student. */
    private \stdClass $student;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        set_config('apikey', 'secret-key', 'mod_spotplayer');
        set_config('nametemplate', '{firstname} {lastname}', 'mod_spotplayer');

        $this->course = $this->getDataGenerator()->create_course();
        $this->instance = $this->getDataGenerator()->create_module('spotplayer', [
            'course' => $this->course->id,
            'accesslimit' => '1-5',
        ]);
        $this->student = $this->getDataGenerator()->create_user([
            'firstname' => 'علی',
            'lastname' => 'رضایی',
            'email' => 'ali@example.com',
            'phone1' => '02188776655',
            'phone2' => '09121112266',
        ]);
    }

    /**
     * A client double whose create_license() returns a fixed licence.
     *
     * @return client&\PHPUnit\Framework\MockObject\MockObject
     */
    private function client_double() {
        return $this->getMockBuilder(client::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create_license', 'update_license', 'get_license'])
            ->getMock();
    }

    /**
     * The licence returned by SpotPlayer in these tests.
     *
     * @return array
     */
    private function created_response(): array {
        return ['_id' => self::LICENSEID, 'key' => '0001abcdef', 'url' => '/' . self::LICENSEID . '/91d07263/'];
    }

    public function test_render_template(): void {
        $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text', 'shortname' => 'mobile', 'name' => 'Mobile',
        ]);
        $user = $this->getDataGenerator()->create_user([
            'firstname' => 'Sara',
            'lastname' => 'Ahmadi',
            'email' => 'sara@example.com',
            'username' => 'sara',
            'idnumber' => 'S-1',
            'phone1' => '021123',
            'phone2' => '0912',
            'profile_field_mobile' => '09350000000',
        ]);

        $this->assertSame('Sara Ahmadi', license_manager::render_template('{firstname}  {lastname}', $user->id));
        $this->assertSame('Sara Ahmadi', license_manager::render_template('{fullname}', $user->id));
        $this->assertSame(
            'sara@example.com sara S-1 021123 0912',
            license_manager::render_template('{email} {username} {idnumber} {phone1} {phone2}', $user->id)
        );
        $this->assertSame('09350000000', license_manager::render_template('{profile_field_mobile}', $user->id));
        $this->assertSame('x', license_manager::render_template(' {profile_field_missing} x {unknown} ', $user->id));
    }

    public function test_issue_creates_licence(): void {
        global $DB;

        $client = $this->client_double();
        $client->expects($this->once())->method('create_license')
            ->with([
                'course' => [self::SPCOURSE],
                'name' => 'علی رضایی',
                'payload' => (string) $this->instance->cmid,
                'test' => false,
                'data' => ['limit' => [self::SPCOURSE => '1-5']],
                'watermark' => ['texts' => [['text' => 'ali@example.com']]],
            ])
            ->willReturn($this->created_response());

        $sink = $this->redirectEvents();
        $licence = (new license_manager($client))->issue($this->instance, $this->student->id);
        $events = $sink->get_events();

        $this->assertEquals(license_manager::STATUS_ISSUED, $licence->status);
        $this->assertSame(self::LICENSEID, $licence->licenseid);
        $this->assertSame('0001abcdef', $licence->licensekey);
        $this->assertSame('/' . self::LICENSEID . '/91d07263/', $licence->licenseurl);
        $this->assertEquals($this->instance->id, $licence->spotplayerid);
        $this->assertEquals(0, $licence->test);

        $record = $DB->get_record('spotplayer_license', ['userid' => $this->student->id, 'spcourseid' => self::SPCOURSE]);
        $this->assertSame('ali@example.com', $record->watermark);
        $this->assertSame('علی رضایی', $record->name);
        $this->assertEquals(license_manager::STATUS_ISSUED, $record->status);

        $this->assertCount(1, $events);
        $this->assertInstanceOf(\mod_spotplayer\event\license_created::class, $events[0]);
        $this->assertEquals($this->student->id, $events[0]->relateduserid);
        $this->assertEquals(\context_module::instance($this->instance->cmid)->id, $events[0]->contextid);
    }

    public function test_issue_returns_existing_licence_without_api_call(): void {
        $client = $this->client_double();
        $client->expects($this->once())->method('create_license')->willReturn($this->created_response());
        $manager = new license_manager($client);

        $first = $manager->issue($this->instance, $this->student->id);
        $second = $manager->issue($this->instance, $this->student->id);

        $this->assertEquals($first->id, $second->id);
    }

    public function test_issue_reuses_licence_of_same_spotplayer_course_in_another_activity(): void {
        global $DB;

        $othercourse = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_module('spotplayer', ['course' => $othercourse->id]);

        $client = $this->client_double();
        $client->expects($this->once())->method('create_license')->willReturn($this->created_response());
        $manager = new license_manager($client);

        $first = $manager->issue($this->instance, $this->student->id);
        $second = $manager->issue($other, $this->student->id);

        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(1, $DB->count_records('spotplayer_license', ['userid' => $this->student->id]));
    }

    /**
     * Data for test_issue_uses_watermark_field_of_activity.
     *
     * @return array
     */
    public static function watermark_field_provider(): array {
        return [
            'email' => ['email', 'ali@example.com'],
            'mobile' => ['phone2', '09121112266'],
            'phone' => ['phone1', '02188776655'],
        ];
    }

    /**
     * The watermark text comes from the profile field chosen in the activity.
     *
     * @dataProvider watermark_field_provider
     * @param string $field Value of the watermarkfield setting.
     * @param string $expected Expected watermark text.
     */
    public function test_issue_uses_watermark_field_of_activity(string $field, string $expected): void {
        $instance = $this->getDataGenerator()->create_module('spotplayer', [
            'course' => $this->course->id,
            'spcourseid' => '5d2ee35bcddc092a304ae5ec',
            'watermarkfield' => $field,
        ]);

        $client = $this->client_double();
        $client->expects($this->once())->method('create_license')
            ->with($this->callback(fn(array $licence) => $licence['watermark'] === ['texts' => [['text' => $expected]]]))
            ->willReturn($this->created_response());

        $licence = (new license_manager($client))->issue($instance, $this->student->id);
        $this->assertSame($expected, $licence->watermark);
    }

    public function test_issue_rejects_unknown_watermark_field(): void {
        $instance = clone $this->instance;
        $instance->watermarkfield = 'password';

        $client = $this->client_double();
        $client->expects($this->never())->method('create_license');

        $this->expectException(\coding_exception::class);
        (new license_manager($client))->issue($instance, $this->student->id);
    }

    public function test_issue_requires_watermark(): void {
        global $DB;

        $instance = $this->getDataGenerator()->create_module('spotplayer', [
            'course' => $this->course->id,
            'watermarkfield' => 'phone2',
        ]);
        $user = $this->getDataGenerator()->create_user(['phone2' => '  ']);
        $client = $this->client_double();
        $client->expects($this->never())->method('create_license');

        try {
            (new license_manager($client))->issue($instance, $user->id);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_emptywatermark', $e->errorcode);
        }
        $this->assertFalse($DB->record_exists('spotplayer_license', ['userid' => $user->id]));
    }

    public function test_issue_rejects_watermark_used_in_same_spotplayer_course(): void {
        $other = $this->getDataGenerator()->create_user();
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $generator->create_license(['userid' => $other->id, 'spcourseid' => self::SPCOURSE, 'watermark' => 'ali@example.com']);

        $client = $this->client_double();
        $client->expects($this->never())->method('create_license');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_duplicatewatermark', 'mod_spotplayer'));
        (new license_manager($client))->issue($this->instance, $this->student->id);
    }

    public function test_issue_records_failure_and_can_retry(): void {
        global $DB;

        $client = $this->client_double();
        $client->expects($this->exactly(2))->method('create_license')
            ->willReturnOnConsecutiveCalls(
                $this->throwException(new api_exception('error_api', 'No credit')),
                $this->created_response()
            );
        $manager = new license_manager($client);

        try {
            $manager->issue($this->instance, $this->student->id);
            $this->fail('Exception expected');
        } catch (api_exception $e) {
            $this->assertSame('No credit', $e->a);
        }
        $record = $DB->get_record('spotplayer_license', ['userid' => $this->student->id], '*', MUST_EXIST);
        $this->assertEquals(license_manager::STATUS_FAILED, $record->status);
        $this->assertStringContainsString('No credit', $record->lasterror);
        $this->assertNull($record->licenseid);

        $licence = $manager->issue($this->instance, $this->student->id);
        $this->assertEquals($record->id, $licence->id);
        $this->assertEquals(license_manager::STATUS_ISSUED, $licence->status);
        $this->assertNull($licence->lasterror);
    }

    public function test_issue_in_test_mode(): void {
        set_config('testmode', 1, 'mod_spotplayer');

        $client = $this->client_double();
        $client->expects($this->once())->method('create_license')
            ->with($this->callback(fn(array $licence) => $licence['test'] === true))
            ->willReturn($this->created_response());

        $licence = (new license_manager($client))->issue($this->instance, $this->student->id);
        $this->assertEquals(1, $licence->test);
    }

    public function test_issue_sends_device_limits_of_activity(): void {
        $instance = $this->getDataGenerator()->create_module('spotplayer', [
            'course' => $this->course->id,
            'spcourseid' => '5d2ee35bcddc092a304ae5ec',
            'devicelimits' => 1,
            'devall' => 3,
            'devwindows' => 1,
            'devmacos' => 0,
            'devlinux' => 0,
            'devandroid' => 2,
            'devios' => 1,
            'devweb' => 1,
        ]);

        $client = $this->client_double();
        $client->expects($this->once())->method('create_license')
            ->with($this->callback(function (array $licence) {
                $this->assertSame(
                    ['p0' => 3, 'p1' => 1, 'p2' => 0, 'p3' => 0, 'p4' => 2, 'p5' => 1, 'p6' => 1],
                    $licence['device']
                );
                return true;
            }))
            ->willReturn($this->created_response());

        (new license_manager($client))->issue($instance, $this->student->id);
    }

    public function test_issue_without_device_limits_uses_panel_defaults(): void {
        $client = $this->client_double();
        $client->expects($this->once())->method('create_license')
            ->with($this->callback(fn(array $licence) => !array_key_exists('device', $licence)))
            ->willReturn($this->created_response());

        (new license_manager($client))->issue($this->instance, $this->student->id);
    }

    public function test_import_existing_licence(): void {
        global $DB;

        $client = $this->client_double();
        $client->expects($this->once())->method('get_license')->with(self::LICENSEID)->willReturn([
            '_id' => self::LICENSEID,
            'key' => '0001imported',
            'name' => 'Ali Rezaei',
            'course' => [self::SPCOURSE, '5d2ee35bcddc092a304ae5ec'],
            'test' => false,
            'watermark' => ['texts' => [['text' => '09121112266']]],
        ]);

        $licence = (new license_manager($client))->import($this->student->id, strtoupper(self::LICENSEID), self::SPCOURSE);

        $this->assertEquals(license_manager::STATUS_ISSUED, $licence->status);
        $this->assertSame(self::LICENSEID, $licence->licenseid);
        $this->assertSame('0001imported', $licence->licensekey);
        $this->assertSame('09121112266', $licence->watermark);
        $this->assertSame('Ali Rezaei', $licence->name);
        $this->assertNull($licence->spotplayerid);
        $this->assertEquals(1, $DB->count_records('spotplayer_license'));
    }

    public function test_import_rejects_licence_of_another_course(): void {
        $client = $this->client_double();
        $client->method('get_license')->willReturn([
            '_id' => self::LICENSEID, 'key' => 'k', 'course' => ['5d2ee35bcddc092a304ae5ec'],
        ]);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_importcourse', 'mod_spotplayer'));
        (new license_manager($client))->import($this->student->id, self::LICENSEID, self::SPCOURSE);
    }

    public function test_import_rejects_user_with_issued_licence(): void {
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $generator->create_license(['userid' => $this->student->id, 'spcourseid' => self::SPCOURSE]);
        $client = $this->client_double();
        $client->expects($this->never())->method('get_license');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_importexists', 'mod_spotplayer'));
        (new license_manager($client))->import($this->student->id, self::LICENSEID, self::SPCOURSE);
    }

    public function test_import_replaces_failed_record_and_rejects_licence_used_by_another_user(): void {
        global $DB;
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $failed = $generator->create_license([
            'userid' => $this->student->id, 'spcourseid' => self::SPCOURSE, 'licenseid' => null,
            'status' => license_manager::STATUS_FAILED,
        ]);
        $client = $this->client_double();
        $client->method('get_license')->willReturn(['_id' => self::LICENSEID, 'key' => 'k', 'name' => 'x']);
        $manager = new license_manager($client);

        $licence = $manager->import($this->student->id, self::LICENSEID, self::SPCOURSE);
        $this->assertEquals($failed->id, $licence->id);
        $this->assertEquals(1, $DB->count_records('spotplayer_license'));

        $other = $this->getDataGenerator()->create_user();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_importused', 'mod_spotplayer'));
        $manager->import($other->id, self::LICENSEID, self::SPCOURSE);
    }

    /**
     * Errors after which SpotPlayer may or may not have created the licence.
     *
     * @return array
     */
    public static function ambiguous_error_provider(): array {
        return [
            'connection' => ['error_apiconnection'],
            'unexpected response' => ['error_apiresponse'],
        ];
    }

    /**
     * After an ambiguous error the student cannot retry; staff can, explicitly.
     *
     * @dataProvider ambiguous_error_provider
     * @param string $errorcode Error raised by the client.
     */
    public function test_ambiguous_failure_is_unknown_and_only_staff_can_retry(string $errorcode): void {
        global $DB;

        $client = $this->client_double();
        $client->expects($this->exactly(2))->method('create_license')
            ->willReturnOnConsecutiveCalls(
                $this->throwException(new api_exception($errorcode)),
                $this->created_response()
            );
        $manager = new license_manager($client);

        try {
            $manager->issue($this->instance, $this->student->id);
            $this->fail('Exception expected');
        } catch (api_exception $e) {
            $this->assertSame($errorcode, $e->errorcode);
        }
        $this->assertEquals(
            license_manager::STATUS_UNKNOWN,
            $DB->get_field('spotplayer_license', 'status', ['userid' => $this->student->id])
        );

        try {
            $manager->issue($this->instance, $this->student->id);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_licenseunknown', $e->errorcode);
        }

        $context = \context_module::instance($this->instance->cmid);
        $this->getDataGenerator()->enrol_user($this->student->id, $this->course->id, 'student');
        $licence = $manager->issue_for($this->instance, $context, $this->student->id, true);
        $this->assertEquals(license_manager::STATUS_ISSUED, $licence->status);
    }

    public function test_request_interrupted_before_the_answer_is_unknown(): void {
        global $DB;
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $generator->create_license([
            'userid' => $this->student->id, 'spcourseid' => self::SPCOURSE, 'licenseid' => null,
            'status' => license_manager::STATUS_PENDING,
        ]);
        $client = $this->client_double();
        $client->expects($this->never())->method('create_license');

        try {
            (new license_manager($client))->issue($this->instance, $this->student->id);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_licenseunknown', $e->errorcode);
        }
        $this->assertEquals(
            license_manager::STATUS_UNKNOWN,
            $DB->get_field('spotplayer_license', 'status', ['userid' => $this->student->id])
        );
    }

    public function test_issue_for_requires_access_to_the_activity(): void {
        $client = $this->client_double();
        $client->expects($this->never())->method('create_license');
        set_coursemodule_visible($this->instance->cmid, 0);
        $context = \context_module::instance($this->instance->cmid);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_noteligible', 'mod_spotplayer'));
        (new license_manager($client))->issue_for($this->instance, $context, $this->student->id);
    }

    public function test_issue_refuses_invalid_spotplayer_course(): void {
        $instance = clone $this->instance;
        $instance->spcourseid = '';
        $client = $this->client_double();
        $client->expects($this->never())->method('create_license');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_spcoursemissing', 'mod_spotplayer'));
        (new license_manager($client))->issue($instance, $this->student->id);
    }

    public function test_import_is_logged_and_refuses_deleted_users(): void {
        $client = $this->client_double();
        $client->method('get_license')->willReturn(['_id' => self::LICENSEID, 'key' => 'k', 'name' => 'x']);
        $manager = new license_manager($client);

        $sink = $this->redirectEvents();
        $manager->import($this->student->id, self::LICENSEID, self::SPCOURSE);
        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(\mod_spotplayer\event\license_imported::class, $events[0]);
        $this->assertEquals($this->student->id, $events[0]->relateduserid);

        $deleted = $this->getDataGenerator()->create_user();
        delete_user($deleted);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_importuser', 'mod_spotplayer'));
        $manager->import($deleted->id, '5dcab540796f5d4d48a65799', self::SPCOURSE);
    }

    public function test_has_issued_licences(): void {
        $this->assertFalse(license_manager::has_issued_licences($this->instance->id));
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $generator->create_license(['userid' => $this->student->id, 'spotplayerid' => $this->instance->id]);
        $this->assertTrue(license_manager::has_issued_licences($this->instance->id));
    }

    public function test_get_license(): void {
        $manager = new license_manager($this->client_double());
        $this->assertNull($manager->get_license($this->student->id, self::SPCOURSE));

        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $generator->create_license(['userid' => $this->student->id, 'spcourseid' => self::SPCOURSE]);

        $this->assertNotNull($manager->get_license($this->student->id, strtoupper(self::SPCOURSE)));
    }
}
