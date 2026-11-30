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

namespace mod_spotplayer\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Tests for the mod_spotplayer privacy provider.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer\privacy\provider
 */
final class provider_test extends provider_testcase {
    /** @var \stdClass First user. */
    protected $user1;

    /** @var \stdClass Second user. */
    protected $user2;

    /**
     * Create two users with one licence each.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $this->user1 = $this->getDataGenerator()->create_user();
        $this->user2 = $this->getDataGenerator()->create_user();
        /** @var \mod_spotplayer_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_spotplayer');
        $generator->create_license(['userid' => $this->user1->id, 'watermark' => '09121111111']);
        $generator->create_license(['userid' => $this->user2->id, 'watermark' => '09122222222']);
    }

    public function test_get_contexts_for_userid(): void {
        $contexts = provider::get_contexts_for_userid($this->user1->id)->get_contextids();
        $this->assertEquals([\context_system::instance()->id], array_values($contexts));

        $other = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid($other->id)->get_contextids());
    }

    public function test_get_users_in_context(): void {
        $userlist = new userlist(\context_system::instance(), 'mod_spotplayer');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$this->user1->id, $this->user2->id], $userlist->get_userids());
    }

    public function test_export_user_data(): void {
        $context = \context_system::instance();
        $this->export_context_data_for_user($this->user1->id, $context, 'mod_spotplayer');

        $data = writer::with_context($context)->get_data([get_string('pluginname', 'mod_spotplayer')]);
        $this->assertCount(1, $data->licences);
        $this->assertSame('09121111111', $data->licences[0]->watermark);
        foreach (['licenseurl', 'test', 'status', 'lasterror', 'timemodified'] as $field) {
            $this->assertObjectHasProperty($field, $data->licences[0]);
        }
    }

    public function test_metadata_describes_every_user_field(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('mod_spotplayer'));
        $fields = [];
        foreach ($collection->get_collection() as $item) {
            if ($item->get_name() === 'spotplayer_license') {
                $fields = array_keys($item->get_privacy_fields());
            }
        }
        $expected = ['userid', 'spcourseid', 'licenseid', 'licensekey', 'licenseurl', 'name', 'watermark', 'test',
            'status', 'lasterror', 'timecreated', 'timemodified'];
        $this->assertEqualsCanonicalizing($expected, $fields);
    }

    public function test_delete_data_for_user(): void {
        global $DB;

        $contextlist = new approved_contextlist($this->user1, 'mod_spotplayer', [\context_system::instance()->id]);
        provider::delete_data_for_user($contextlist);

        $this->assertFalse($DB->record_exists('spotplayer_license', ['userid' => $this->user1->id]));
        $this->assertTrue($DB->record_exists('spotplayer_license', ['userid' => $this->user2->id]));
    }

    public function test_delete_data_for_users(): void {
        global $DB;

        $userlist = new approved_userlist(\context_system::instance(), 'mod_spotplayer', [$this->user2->id]);
        provider::delete_data_for_users($userlist);

        $this->assertTrue($DB->record_exists('spotplayer_license', ['userid' => $this->user1->id]));
        $this->assertFalse($DB->record_exists('spotplayer_license', ['userid' => $this->user2->id]));
    }

    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;

        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertEquals(0, $DB->count_records('spotplayer_license'));
    }
}
