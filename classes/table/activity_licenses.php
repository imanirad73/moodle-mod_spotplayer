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

namespace mod_spotplayer\table;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/tablelib.php');

use mod_spotplayer\local\license_manager;

/**
 * Students of an activity and their SpotPlayer licences, for teachers.
 *
 * Lists the active participants allowed to get a licence. Licence keys are never selected.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity_licenses extends \table_sql {
    /** @var \stdClass Activity instance. */
    private \stdClass $spotplayer;

    /** @var \context_module Activity context. */
    private \context_module $context;

    /** @var bool The current user may create licences for students. */
    private bool $canmanage;

    /**
     * Constructor.
     *
     * @param \stdClass $spotplayer Activity instance with cmid.
     * @param \context_module $context Activity context.
     * @param bool $canmanage Show the actions to create licences.
     * @param string $download Download format, or empty to show the table.
     */
    public function __construct(\stdClass $spotplayer, \context_module $context, bool $canmanage, string $download = '') {
        parent::__construct('mod_spotplayer-activity-licenses-' . $spotplayer->id);
        $this->spotplayer = $spotplayer;
        $this->context = $context;
        $this->canmanage = $canmanage && $download === '';

        $filename = clean_filename(format_string($spotplayer->name) . '-' . get_string('licenses', 'mod_spotplayer'));
        $this->is_downloading($download, $filename);

        $columns = ['fullname', 'email', 'status', 'watermark', 'timecreated', 'panel'];
        $headers = [
            get_string('fullname'),
            get_string('email'),
            get_string('licensestatus', 'mod_spotplayer'),
            get_string('watermarktext', 'mod_spotplayer'),
            get_string('licensetime', 'mod_spotplayer'),
            get_string('panel', 'mod_spotplayer'),
        ];
        if ($this->canmanage) {
            $columns[] = 'actions';
            $headers[] = get_string('actions');
        }
        $this->define_columns($columns);
        $this->define_headers($headers);
        $this->sortable(true, 'lastname');
        $this->no_sorting('panel');
        $this->no_sorting('actions');
        $this->collapsible(false);
        $this->is_downloadable(true);
        $this->show_download_buttons_at([TABLE_P_BOTTOM]);

        [$from, $where, $params] = self::base_sql($spotplayer, $context);
        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $fields = "u.id, {$namefields}, u.email, l.id AS licid, l.status, l.licenseid, l.watermark, l.test,
                   l.lasterror, l.timecreated";
        $this->set_sql($fields, $from, $where, $params);
        $this->set_count_sql("SELECT COUNT(1) FROM {$from} WHERE {$where}", $params);
    }

    /**
     * FROM, WHERE and parameters joining the eligible participants to their licence for the SpotPlayer course.
     *
     * @param \stdClass $spotplayer Activity instance.
     * @param \context_module $context Activity context.
     * @return array [from, where, params]
     */
    private static function base_sql(\stdClass $spotplayer, \context_module $context): array {
        [$enrolsql, $params] = get_enrolled_sql($context, 'mod/spotplayer:getlicense', 0, true);
        $from = "{user} u
                 JOIN ({$enrolsql}) je ON je.id = u.id
            LEFT JOIN {spotplayer_license} l ON l.userid = u.id AND l.spcourseid = :spcourseid";
        $params['spcourseid'] = \core_text::strtolower($spotplayer->spcourseid);
        return [$from, 'u.deleted = 0', $params];
    }

    /**
     * Counts for the summary above the table.
     *
     * @param \stdClass $spotplayer Activity instance.
     * @param \context_module $context Activity context.
     * @return int[] students, issued, failed and none (no licence or an unfinished request).
     */
    public static function summary(\stdClass $spotplayer, \context_module $context): array {
        global $DB;

        [$from, $where, $params] = self::base_sql($spotplayer, $context);
        $params['issued'] = license_manager::STATUS_ISSUED;
        $params['failed'] = license_manager::STATUS_FAILED;
        $counts = $DB->get_record_sql("SELECT COUNT(1) AS students,
                                              SUM(CASE WHEN l.status = :issued THEN 1 ELSE 0 END) AS issued,
                                              SUM(CASE WHEN l.status = :failed THEN 1 ELSE 0 END) AS failed
                                         FROM {$from}
                                        WHERE {$where}", $params);
        $students = (int) $counts->students;
        $issued = (int) $counts->issued;
        $failed = (int) $counts->failed;
        return ['students' => $students, 'issued' => $issued, 'failed' => $failed, 'none' => $students - $issued - $failed];
    }

    /**
     * Full name, linked to the user's profile in the course.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_fullname($row) {
        $name = fullname($row, has_capability('moodle/site:viewfullnames', $this->context));
        if ($this->is_downloading()) {
            return $name;
        }
        $url = new \moodle_url('/user/view.php', ['id' => $row->id, 'course' => $this->spotplayer->course]);
        return \html_writer::link($url, s($name));
    }

    /**
     * Email address.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_email($row) {
        return $this->is_downloading() ? $row->email : s($row->email);
    }

    /**
     * Licence status, with the last error of a failed request.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_status($row) {
        return status_column::format($row, $this->is_downloading());
    }

    /**
     * Watermark text of the licence.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_watermark($row) {
        $text = (string) ($row->watermark ?? '');
        return $this->is_downloading() ? $text : s($text);
    }

    /**
     * When the licence record was created.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_timecreated($row) {
        return $row->timecreated ? userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')) : '';
    }

    /**
     * Link to the licence in the SpotPlayer panel.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_panel($row) {
        return status_column::panel_link($row, $this->is_downloading());
    }

    /**
     * Button to create the licence, or to retry a failed one.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_actions($row) {
        global $OUTPUT;

        if ($row->status !== null && (int) $row->status === license_manager::STATUS_ISSUED) {
            return '';
        }
        $url = new \moodle_url('/mod/spotplayer/view.php', [
            'id' => $this->spotplayer->cmid,
            'action' => 'issuefor',
            'userid' => $row->id,
        ]);
        $label = $row->licid ? get_string('tryagain', 'mod_spotplayer') : get_string('createlicense', 'mod_spotplayer');
        return $OUTPUT->render(new \single_button($url, $label, 'post'));
    }
}
