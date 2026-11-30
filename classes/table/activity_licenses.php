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
 * Lists the active participants allowed to get a licence. User identity fields follow the site settings, the
 * watermark text is shown to users who manage licences or may see user identity, and licence keys are never
 * selected.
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

    /** @var bool The current user sees full names in full. */
    private bool $viewfullnames;

    /** @var string[] User identity fields shown, as allowed by the site settings. */
    private array $identityfields;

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
        $this->viewfullnames = has_capability('moodle/site:viewfullnames', $context);

        $filename = clean_filename(format_string($spotplayer->name) . '-' . get_string('licenses', 'mod_spotplayer'));
        $this->is_downloading($download, $filename);

        $identity = \core_user\fields::for_identity($context, false);
        $this->identityfields = $identity->get_required_fields();
        $showwatermark = $canmanage || has_capability('moodle/site:viewuseridentity', $context);

        $columns = ['fullname'];
        $headers = [get_string('fullname')];
        foreach ($this->identityfields as $field) {
            $columns[] = $field;
            $headers[] = \core_user\fields::get_display_name($field);
        }
        $columns[] = 'status';
        $headers[] = get_string('licensestatus', 'mod_spotplayer');
        if ($showwatermark) {
            $columns[] = 'watermark';
            $headers[] = get_string('watermarktext', 'mod_spotplayer');
        }
        array_push($columns, 'timecreated', 'panel');
        array_push($headers, get_string('licensetime', 'mod_spotplayer'), get_string('panel', 'mod_spotplayer'));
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
        $identitysql = $identity->get_sql('u', true, '', '', true);
        $fields = "u.id, {$namefields}{$identitysql->selects}, l.id AS licid, l.status, l.licenseid, l.watermark,
                   l.test, l.lasterror, l.timecreated";
        $from .= ' ' . $identitysql->joins;
        $params += $identitysql->params;
        $this->set_sql($fields, $from, $where, $params);
        $this->set_count_sql("SELECT COUNT(1) FROM {$from} WHERE {$where}", $params);
    }

    /**
     * FROM, WHERE and parameters joining the enrolled participants to their licence for the SpotPlayer course.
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
     * @return int[] students, issued, failed, unknown and none (no licence yet).
     */
    public static function summary(\stdClass $spotplayer, \context_module $context): array {
        global $DB;

        [$from, $where, $params] = self::base_sql($spotplayer, $context);
        $params['issued'] = license_manager::STATUS_ISSUED;
        $params['failed'] = license_manager::STATUS_FAILED;
        $params['unknown'] = license_manager::STATUS_UNKNOWN;
        $params['pending'] = license_manager::STATUS_PENDING;
        $counts = $DB->get_record_sql("SELECT COUNT(1) AS students,
                                              SUM(CASE WHEN l.status = :issued THEN 1 ELSE 0 END) AS issued,
                                              SUM(CASE WHEN l.status = :failed THEN 1 ELSE 0 END) AS failed,
                                              SUM(CASE WHEN l.status = :unknown OR l.status = :pending THEN 1 ELSE 0 END)
                                                  AS unknown
                                         FROM {$from}
                                        WHERE {$where}", $params);
        $result = ['students' => (int) $counts->students, 'issued' => (int) $counts->issued,
            'failed' => (int) $counts->failed, 'unknown' => (int) $counts->unknown];
        $result['none'] = $result['students'] - $result['issued'] - $result['failed'] - $result['unknown'];
        return $result;
    }

    /**
     * Full name, linked to the user's profile in the course.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_fullname($row) {
        $name = fullname($row, $this->viewfullnames);
        if ($this->is_downloading()) {
            return $name;
        }
        $url = new \moodle_url('/user/view.php', ['id' => $row->id, 'course' => $this->spotplayer->course]);
        return \html_writer::link($url, s($name));
    }

    /**
     * User identity fields and other plain columns, escaped.
     *
     * @param string $column Column name.
     * @param \stdClass $row Row.
     * @return string|null
     */
    public function other_cols($column, $row) {
        if (!in_array($column, $this->identityfields, true)) {
            return null;
        }
        $value = (string) ($row->$column ?? '');
        return $this->is_downloading() ? $value : s($value);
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
        return status_column::panel_link($row, $this->is_downloading(), fullname($row, $this->viewfullnames));
    }

    /**
     * Button to create the licence, to retry after a refusal, or to retry explicitly after an unclear outcome.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_actions($row) {
        global $OUTPUT;

        $status = $row->status === null ? null : (int) $row->status;
        if ($status === license_manager::STATUS_ISSUED) {
            return '';
        }
        $params = ['id' => $this->spotplayer->cmid, 'action' => 'issuefor', 'userid' => $row->id];
        $name = fullname($row, $this->viewfullnames);
        if ($status === license_manager::STATUS_UNKNOWN || $status === license_manager::STATUS_PENDING) {
            $params['force'] = 1;
            $label = get_string('tryagainanyway', 'mod_spotplayer');
            $arialabel = get_string('tryagainanywayfor', 'mod_spotplayer', $name);
        } else if ($status === license_manager::STATUS_FAILED) {
            $label = get_string('tryagain', 'mod_spotplayer');
            $arialabel = get_string('tryagainfor', 'mod_spotplayer', $name);
        } else {
            $label = get_string('createlicense', 'mod_spotplayer');
            $arialabel = get_string('createlicensefor', 'mod_spotplayer', $name);
        }
        $button = new \single_button(new \moodle_url('/mod/spotplayer/view.php', $params), $label, 'post');
        $button->set_attribute('aria-label', $arialabel);
        return $OUTPUT->render($button);
    }
}
