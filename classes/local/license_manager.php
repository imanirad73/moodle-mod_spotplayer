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
 * Issues SpotPlayer licences and keeps their records.
 *
 * A user holds at most one licence per SpotPlayer course, whichever activity issued it.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class license_manager {
    /** @var int The licence is being created. */
    public const STATUS_PENDING = 0;

    /** @var int SpotPlayer created the licence. */
    public const STATUS_ISSUED = 1;

    /** @var int SpotPlayer refused the last attempt to create the licence; it can be tried again. */
    public const STATUS_FAILED = 2;

    /**
     * @var int The last attempt ended without a clear answer (timeout, broken response, interrupted request), so
     * SpotPlayer may have created and charged the licence. Only staff may try again, or import the licence.
     */
    public const STATUS_UNKNOWN = 3;

    /** @var string[] Client error codes after which SpotPlayer may still have created the licence. */
    private const AMBIGUOUS_ERRORS = ['error_apiconnection', 'error_apiresponse'];

    /** @var int Seconds to wait for the lock of another request issuing the same licence. */
    private const LOCK_TIMEOUT = 15;

    /** @var string[] User profile fields an activity can use as the watermark text; the first is the default. */
    public const WATERMARK_FIELDS = ['email', 'phone2', 'phone1'];

    /** @var string Pattern of an access limit, e.g. 0-, 1-5 or 1,4-6,10-. */
    public const ACCESSLIMIT_PATTERN = '/^\d+(-\d*)?(,\d+(-\d*)?)*$/';

    /** @var int[] Device limit fields of an activity and their defaults; devall is the total over all kinds. */
    public const DEVICE_DEFAULTS = [
        'devall' => 2,
        'devwindows' => 1,
        'devmacos' => 1,
        'devlinux' => 0,
        'devandroid' => 1,
        'devios' => 1,
        'devweb' => 1,
    ];

    /** @var int Highest device limit SpotPlayer accepts. */
    public const DEVICE_MAX = 99;

    /** @var string[] SpotPlayer device limit keys and the activity fields that hold them; p0 is the total. */
    public const DEVICE_FIELDS = [
        'p0' => 'devall',
        'p1' => 'devwindows',
        'p2' => 'devmacos',
        'p3' => 'devlinux',
        'p4' => 'devandroid',
        'p5' => 'devios',
        'p6' => 'devweb',
    ];

    /** @var string[] User fields available as template placeholders. */
    private const USER_FIELDS = ['firstname', 'lastname', 'email', 'username', 'idnumber', 'phone1', 'phone2'];

    /** @var client|null API client; created from the settings when first needed. */
    private ?client $client;

    /**
     * Constructor.
     *
     * @param client|null $client API client, for tests.
     */
    public function __construct(?client $client = null) {
        $this->client = $client;
    }

    /**
     * Get the licence record of a user for a SpotPlayer course.
     *
     * @param int $userid User id.
     * @param string $spcourseid SpotPlayer course id.
     * @return \stdClass|null The record, whatever its status, or null.
     */
    public function get_license(int $userid, string $spcourseid): ?\stdClass {
        global $DB;

        $record = $DB->get_record('spotplayer_license', [
            'userid' => $userid,
            'spcourseid' => \core_text::strtolower(trim($spcourseid)),
        ]);
        return $record ?: null;
    }

    /**
     * Issue a licence to a user for the SpotPlayer course of an activity.
     *
     * Returns the existing licence if the user already has one for that SpotPlayer course. A licence whose
     * last attempt ended without a clear answer is not requested again unless $force is set, because
     * SpotPlayer may already have created and charged it. Capability checks are the caller's responsibility.
     *
     * @param \stdClass $spotplayer Activity instance record; cmid is used as the licence payload when set.
     * @param int $userid User id.
     * @param bool $force Request the licence even after an unclear outcome (staff only).
     * @return \stdClass The licence record with status STATUS_ISSUED.
     * @throws \moodle_exception If the name or watermark is empty, the watermark is taken, the outcome of an
     *     earlier attempt is unknown, or the request is locked.
     * @throws api_exception If the request fails; the record is then saved as STATUS_FAILED or STATUS_UNKNOWN.
     */
    public function issue(\stdClass $spotplayer, int $userid, bool $force = false): \stdClass {
        global $DB;

        $spcourseid = \core_text::strtolower(trim((string) $spotplayer->spcourseid));
        if (!preg_match(client::ID_PATTERN, $spcourseid)) {
            throw new \moodle_exception('error_spcoursemissing', 'mod_spotplayer');
        }

        $existing = $this->get_license($userid, $spcourseid);
        if ($existing && $existing->status == self::STATUS_ISSUED) {
            return $existing;
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('mod_spotplayer');
        $lock = $lockfactory->get_lock('license_' . $userid . '_' . $spcourseid, self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new \moodle_exception('error_locktimeout', 'mod_spotplayer');
        }

        try {
            // Another request may have issued the licence while we waited for the lock.
            $existing = $this->get_license($userid, $spcourseid);
            if ($existing && $existing->status == self::STATUS_ISSUED) {
                return $existing;
            }
            // Holding the lock, a pending record can only come from a request that stopped before the answer.
            if ($existing && $existing->status == self::STATUS_PENDING) {
                $existing->status = self::STATUS_UNKNOWN;
                $existing->timemodified = time();
                $DB->update_record('spotplayer_license', $existing);
            }
            if ($existing && $existing->status == self::STATUS_UNKNOWN && !$force) {
                throw new \moodle_exception('error_licenseunknown', 'mod_spotplayer');
            }
            return $this->create($spotplayer, $spcourseid, $userid, $existing);
        } finally {
            $lock->release();
        }
    }

    /**
     * Whether an activity has issued licences, which ties it to its SpotPlayer course.
     *
     * @param int $spotplayerid Activity instance id.
     * @return bool
     */
    public static function has_issued_licences(int $spotplayerid): bool {
        global $DB;
        return $DB->record_exists_select(
            'spotplayer_license',
            'spotplayerid = :spotplayerid AND status <> :failed',
            ['spotplayerid' => $spotplayerid, 'failed' => self::STATUS_FAILED]
        );
    }

    /**
     * Whether a user may get a licence in an activity: actively enrolled with the capability, and able to see
     * the activity (visibility and access restrictions).
     *
     * @param \cm_info $cm Course module.
     * @param int $userid User id.
     * @return bool
     */
    public static function is_eligible(\cm_info $cm, int $userid): bool {
        $context = \context_module::instance($cm->id);
        return is_enrolled($context, $userid, 'mod/spotplayer:getlicense', true)
            && \core_availability\info_module::is_user_visible($cm, $userid, false);
    }

    /**
     * Issue a licence to another user, for example by a teacher.
     *
     * The user must be able to get a licence in the activity (see is_eligible()). Checking that the current
     * user may manage licences is the caller's responsibility.
     *
     * @param \stdClass $spotplayer Activity instance record with cmid.
     * @param \context_module $context Activity context.
     * @param int $userid The user who gets the licence.
     * @param bool $force Request the licence even after an unclear outcome of an earlier attempt.
     * @return \stdClass The licence record.
     * @throws \moodle_exception If the user cannot get a licence in this activity.
     */
    public function issue_for(\stdClass $spotplayer, \context_module $context, int $userid, bool $force = false): \stdClass {
        $cm = get_fast_modinfo($context->get_course_context()->instanceid)->get_cm($context->instanceid);
        if (!self::is_eligible($cm, $userid)) {
            throw new \moodle_exception('error_noteligible', 'mod_spotplayer');
        }
        return $this->issue($spotplayer, $userid, $force);
    }

    /**
     * Record an existing SpotPlayer licence as the licence of a user, e.g. one created in the panel.
     *
     * The licence is read from SpotPlayer to get its key. It must not already belong to another user here, and
     * the user must not already have an issued licence for the SpotPlayer course. A failed or unfinished
     * record of the user is replaced.
     *
     * @param int $userid User id.
     * @param string $licenseid SpotPlayer licence id.
     * @param string $spcourseid SpotPlayer course id the licence is recorded for.
     * @return \stdClass The licence record.
     * @throws \moodle_exception If the licence cannot be imported.
     */
    public function import(int $userid, string $licenseid, string $spcourseid): \stdClass {
        global $DB;

        $user = \core_user::get_user($userid);
        if (!$user || $user->deleted || isguestuser($user)) {
            throw new \moodle_exception('error_importuser', 'mod_spotplayer');
        }
        $licenseid = client::clean_id($licenseid);
        $spcourseid = \core_text::strtolower(trim($spcourseid));
        $existing = $this->get_license($userid, $spcourseid);
        if ($existing && $existing->status == self::STATUS_ISSUED) {
            throw new \moodle_exception('error_importexists', 'mod_spotplayer');
        }
        $select = 'licenseid = :licenseid AND NOT (userid = :userid AND spcourseid = :spcourseid)';
        $params = ['licenseid' => $licenseid, 'userid' => $userid, 'spcourseid' => $spcourseid];
        if ($DB->record_exists_select('spotplayer_license', $select, $params)) {
            throw new \moodle_exception('error_importused', 'mod_spotplayer');
        }

        $response = $this->get_client()->get_license($licenseid);
        if (($response['_id'] ?? '') !== $licenseid || empty($response['key'])) {
            throw new api_exception('error_apiresponse', null, 'Licence read without matching _id or key');
        }
        $courses = $response['course'] ?? null;
        if (is_array($courses) && !in_array($spcourseid, array_map('strtolower', $courses), true)) {
            throw new \moodle_exception('error_importcourse', 'mod_spotplayer');
        }

        $now = time();
        $record = $existing ?: (object) ['userid' => $userid, 'spcourseid' => $spcourseid, 'timecreated' => $now];
        $record->spotplayerid = null;
        $record->licenseid = $licenseid;
        $record->licensekey = (string) $response['key'];
        $record->licenseurl = isset($response['url']) ? \core_text::substr((string) $response['url'], 0, 255) : null;
        $record->name = \core_text::substr(trim((string) ($response['name'] ?? '')), 0, 255);
        $record->watermark = \core_text::substr(trim((string) ($response['watermark']['texts'][0]['text'] ?? '')), 0, 255);
        $record->test = empty($response['test']) ? 0 : 1;
        $record->status = self::STATUS_ISSUED;
        $record->lasterror = null;
        $record->timemodified = $now;
        if (empty($record->id)) {
            $record->id = $DB->insert_record('spotplayer_license', $record);
        } else {
            $DB->update_record('spotplayer_license', $record);
        }

        \mod_spotplayer\event\license_imported::create([
            'objectid' => $record->id,
            'relateduserid' => $userid,
            'context' => \context_system::instance(),
            'other' => ['licenseid' => $licenseid],
        ])->trigger();

        return $DB->get_record('spotplayer_license', ['id' => $record->id], '*', MUST_EXIST);
    }

    /**
     * Link to a licence in the SpotPlayer panel, where it can be edited or disabled.
     *
     * @param string $licenseid SpotPlayer licence id.
     * @return string
     */
    public static function panel_url(string $licenseid): string {
        return client::LICENSE_URL . client::clean_id($licenseid);
    }

    /**
     * Replace the placeholders of a template with values from a user's profile.
     *
     * Unknown placeholders become empty, and runs of white space become one space.
     *
     * @param string $template Template, e.g. "{firstname} {lastname}".
     * @param int $userid User id.
     * @return string The text, at most 255 characters.
     */
    public static function render_template(string $template, int $userid): string {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');

        $user = \core_user::get_user($userid, '*', MUST_EXIST);
        $values = ['{fullname}' => fullname($user)];
        foreach (self::USER_FIELDS as $field) {
            $values['{' . $field . '}'] = (string) ($user->$field ?? '');
        }
        foreach ((array) profile_user_record($userid, false) as $shortname => $value) {
            $values['{profile_field_' . $shortname . '}'] = is_scalar($value) ? (string) $value : '';
        }

        $text = strtr($template, $values);
        $text = preg_replace('/\{[a-z0-9_]+\}/i', '', $text);
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        return \core_text::substr($text, 0, 255);
    }

    /**
     * The watermark text of a user: the value of the profile field chosen in the activity.
     *
     * @param string $field One of WATERMARK_FIELDS.
     * @param int $userid User id.
     * @return string The trimmed value, at most 255 characters; empty if the field is empty.
     * @throws \coding_exception If the field is not allowed.
     */
    public static function watermark_text(string $field, int $userid): string {
        if (!in_array($field, self::WATERMARK_FIELDS, true)) {
            throw new \coding_exception('Invalid watermark field: ' . $field);
        }
        $user = \core_user::get_user($userid, 'id, ' . $field, MUST_EXIST);
        return \core_text::substr(trim((string) $user->$field), 0, 255);
    }

    /**
     * Create the licence in SpotPlayer and save it. The caller holds the lock.
     *
     * @param \stdClass $spotplayer Activity instance record.
     * @param string $spcourseid Normalised SpotPlayer course id.
     * @param int $userid User id.
     * @param \stdClass|null $record Existing pending or failed record, if any.
     * @return \stdClass The issued licence record.
     */
    private function create(\stdClass $spotplayer, string $spcourseid, int $userid, ?\stdClass $record): \stdClass {
        global $DB;

        $name = self::render_template((string) get_config('mod_spotplayer', 'nametemplate'), $userid);
        $watermark = self::watermark_text($spotplayer->watermarkfield ?? self::WATERMARK_FIELDS[0], $userid);
        if ($watermark === '') {
            throw new \moodle_exception('error_emptywatermark', 'mod_spotplayer');
        }
        if ($name === '') {
            $name = $watermark;
        }
        $select = 'spcourseid = :spcourseid AND watermark = :watermark AND userid <> :userid';
        $params = ['spcourseid' => $spcourseid, 'watermark' => $watermark, 'userid' => $userid];
        if ($DB->record_exists_select('spotplayer_license', $select, $params)) {
            throw new \moodle_exception('error_duplicatewatermark', 'mod_spotplayer');
        }

        $test = (bool) get_config('mod_spotplayer', 'testmode');
        $now = time();
        if (!$record) {
            $record = (object) [
                'userid' => $userid,
                'spcourseid' => $spcourseid,
                'timecreated' => $now,
            ];
        }
        $record->spotplayerid = $spotplayer->id;
        $record->name = $name;
        $record->watermark = $watermark;
        $record->test = (int) $test;
        $record->status = self::STATUS_PENDING;
        $record->timemodified = $now;
        if (empty($record->id)) {
            $record->id = $DB->insert_record('spotplayer_license', $record);
        } else {
            $DB->update_record('spotplayer_license', $record);
        }

        $request = [
            'course' => [$spcourseid],
            'name' => $name,
            'payload' => isset($spotplayer->cmid) ? (string) $spotplayer->cmid : '',
            'test' => $test,
            'data' => ['limit' => [$spcourseid => (string) $spotplayer->accesslimit]],
            'watermark' => ['texts' => [['text' => $watermark]]],
        ];
        // Without limits in the activity, SpotPlayer applies the defaults of the panel.
        if (!empty($spotplayer->devicelimits)) {
            $request['device'] = [];
            foreach (self::DEVICE_FIELDS as $key => $field) {
                $request['device'][$key] = (int) $spotplayer->$field;
            }
        }

        try {
            $response = $this->get_client()->create_license($request);
        } catch (api_exception $e) {
            $ambiguous = in_array($e->errorcode, self::AMBIGUOUS_ERRORS, true);
            $record->status = $ambiguous ? self::STATUS_UNKNOWN : self::STATUS_FAILED;
            $record->lasterror = \core_text::substr($e->getMessage(), 0, 1000);
            $record->timemodified = time();
            $DB->update_record('spotplayer_license', $record);
            throw $e;
        }

        $record->licenseid = $response['_id'];
        $record->licensekey = (string) $response['key'];
        $record->licenseurl = isset($response['url']) ? \core_text::substr((string) $response['url'], 0, 255) : null;
        $record->status = self::STATUS_ISSUED;
        $record->lasterror = null;
        $record->timemodified = time();
        $DB->update_record('spotplayer_license', $record);

        if (isset($spotplayer->cmid)) {
            \mod_spotplayer\event\license_created::create([
                'objectid' => $record->id,
                'relateduserid' => $userid,
                'context' => \context_module::instance($spotplayer->cmid),
                'other' => ['licenseid' => $record->licenseid, 'test' => $record->test],
            ])->trigger();
        }

        return $DB->get_record('spotplayer_license', ['id' => $record->id], '*', MUST_EXIST);
    }

    /**
     * The API client, created from the plugin settings on first use.
     *
     * @return client
     */
    private function get_client(): client {
        if ($this->client === null) {
            $this->client = client::from_config();
        }
        return $this->client;
    }
}
