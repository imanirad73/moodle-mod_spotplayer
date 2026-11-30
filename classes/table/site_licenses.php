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

/**
 * All SpotPlayer licences of the site, for administrators.
 *
 * Shows for each licence whether its user is still actively enrolled in the course of the activity that
 * issued it, so that licences of users who left can be edited in the SpotPlayer panel.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class site_licenses extends \table_sql {
    /** @var bool Only licences of users no longer enrolled are listed. */
    private bool $notenrolled;

    /**
     * Constructor.
     *
     * @param bool $notenrolled Only licences of users no longer enrolled in the course of their activity.
     * @param string $download Download format, or empty to show the table.
     */
    public function __construct(bool $notenrolled, string $download = '') {
        global $DB;

        parent::__construct('mod_spotplayer-site-licenses');
        $this->notenrolled = $notenrolled;
        $this->is_downloading($download, clean_filename(get_string('sitelicenses', 'mod_spotplayer')));

        $this->define_columns([
            'fullname', 'email', 'coursename', 'activityname', 'spcourseid', 'status', 'enrolled', 'watermark',
            'timecreated', 'panel',
        ]);
        $this->define_headers([
            get_string('fullname'),
            get_string('email'),
            get_string('course'),
            get_string('activity'),
            get_string('spcourseid', 'mod_spotplayer'),
            get_string('licensestatus', 'mod_spotplayer'),
            get_string('enrolledincourse', 'mod_spotplayer'),
            get_string('watermarktext', 'mod_spotplayer'),
            get_string('licensetime', 'mod_spotplayer'),
            get_string('panel', 'mod_spotplayer'),
        ]);
        $this->sortable(true, 'timecreated', SORT_DESC);
        $this->no_sorting('panel');
        $this->collapsible(false);
        $this->is_downloadable(true);
        $this->show_download_buttons_at([TABLE_P_BOTTOM]);

        $now = time();
        $active = "EXISTS (SELECT 1
                             FROM {user_enrolments} ue
                             JOIN {enrol} e ON e.id = ue.enrolid
                            WHERE e.courseid = s.course AND ue.userid = l.userid
                                  AND ue.status = :uestatus%1\$s AND e.status = :estatus%1\$s
                                  AND ue.timestart <= :timestart%1\$s
                                  AND (ue.timeend = 0 OR ue.timeend > :timeend%1\$s))";
        $params = [
            'moduleid' => $DB->get_field('modules', 'id', ['name' => 'spotplayer'], MUST_EXIST),
        ];
        foreach (['a', 'b'] as $suffix) {
            $params += [
                'uestatus' . $suffix => ENROL_USER_ACTIVE,
                'estatus' . $suffix => ENROL_INSTANCE_ENABLED,
                'timestart' . $suffix => $now,
                'timeend' . $suffix => $now,
            ];
        }

        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $fields = "l.id, l.userid, {$namefields}, u.email, u.deleted AS userdeleted, l.spcourseid, l.status, l.licenseid,
                   l.watermark, l.test,
                   l.lasterror, l.timecreated, s.name AS activityname, c.id AS courseid, c.fullname AS coursename,
                   cm.id AS cmid,
                   CASE WHEN s.id IS NULL THEN NULL WHEN " . sprintf($active, 'a') . " THEN 1 ELSE 0 END AS enrolled";
        $from = "{spotplayer_license} l
                 JOIN {user} u ON u.id = l.userid
            LEFT JOIN {spotplayer} s ON s.id = l.spotplayerid
            LEFT JOIN {course} c ON c.id = s.course
            LEFT JOIN {course_modules} cm ON cm.instance = s.id AND cm.module = :moduleid";
        // Licences of deleted users stay listed: they still work in SpotPlayer.
        $where = '1 = 1';
        if ($notenrolled) {
            // Licences that may need attention in the panel: the user is deleted or no longer enrolled, or the
            // licence is no longer linked to an activity (deleted activity or course, or imported).
            $where = '(u.deleted = 1 OR s.id IS NULL OR NOT ' . sprintf($active, 'b') . ')';
        } else {
            foreach (['uestatusb', 'estatusb', 'timestartb', 'timeendb'] as $unused) {
                unset($params[$unused]);
            }
        }
        $this->set_sql($fields, $from, $where, $params);
        $this->set_count_sql("SELECT COUNT(1) FROM {$from} WHERE {$where}", $params);
    }

    /**
     * Message shown instead of an empty table.
     */
    public function print_nothing_to_display() {
        global $OUTPUT;
        $message = get_string($this->notenrolled ? 'nolicenses_notenrolled' : 'nolicenses_site', 'mod_spotplayer');
        echo $OUTPUT->notification($message, \core\output\notification::NOTIFY_INFO);
    }

    /**
     * Full name, linked to the user's profile.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_fullname($row) {
        $name = fullname($row, true);
        if (!empty($row->userdeleted)) {
            $deleted = get_string('userdeleted', 'mod_spotplayer');
            return $this->is_downloading() ? $name . ' (' . $deleted . ')'
                : s($name) . ' ' . \html_writer::span(s($deleted), 'badge bg-secondary badge-secondary');
        }
        if ($this->is_downloading()) {
            return $name;
        }
        return \html_writer::link(new \moodle_url('/user/profile.php', ['id' => $row->userid]), s($name));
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
     * Course of the activity that issued the licence.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_coursename($row) {
        if (empty($row->courseid)) {
            return '';
        }
        $name = format_string($row->coursename, true, ['context' => \context_course::instance($row->courseid)]);
        if ($this->is_downloading()) {
            return $name;
        }
        return \html_writer::link(new \moodle_url('/course/view.php', ['id' => $row->courseid]), $name);
    }

    /**
     * Activity that issued the licence; empty if it was deleted or the licence was imported.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_activityname($row) {
        if (empty($row->cmid)) {
            return $this->is_downloading() ? '' : \html_writer::span(get_string('activitydeleted', 'mod_spotplayer'), 'text-muted');
        }
        $name = format_string($row->activityname, true, ['context' => \context_module::instance($row->cmid)]);
        if ($this->is_downloading()) {
            return $name;
        }
        return \html_writer::link(new \moodle_url('/mod/spotplayer/view.php', ['id' => $row->cmid]), $name);
    }

    /**
     * SpotPlayer course id.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_spcourseid($row) {
        return $this->is_downloading() ? $row->spcourseid : \html_writer::tag('code', s($row->spcourseid));
    }

    /**
     * Licence status.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_status($row) {
        return status_column::format($row, $this->is_downloading());
    }

    /**
     * Whether the user is still actively enrolled in the course of the activity.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_enrolled($row) {
        if ($row->enrolled === null) {
            return '';
        }
        if ((int) $row->enrolled === 1) {
            return get_string('yes');
        }
        $text = get_string('no');
        return $this->is_downloading() ? $text : \html_writer::span($text, 'badge bg-warning badge-warning text-dark');
    }

    /**
     * Watermark text of the licence.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_watermark($row) {
        return $this->is_downloading() ? (string) $row->watermark : s($row->watermark);
    }

    /**
     * When the licence record was created.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_timecreated($row) {
        return userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig'));
    }

    /**
     * Link to the licence in the SpotPlayer panel.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_panel($row) {
        return status_column::panel_link($row, $this->is_downloading(), fullname($row, true));
    }
}
