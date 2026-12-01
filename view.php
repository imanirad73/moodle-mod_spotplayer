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

/**
 * Shows a SpotPlayer activity: the licence of a student, the licences of the students for teachers.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'spotplayer');
$spotplayer = $DB->get_record('spotplayer', ['id' => $cm->instance], '*', MUST_EXIST);
$spotplayer->cmid = $cm->id;

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/spotplayer:view', $context);

$pageurl = new moodle_url('/mod/spotplayer/view.php', ['id' => $cm->id]);
$PAGE->set_url($pageurl);
$PAGE->set_title(format_string($spotplayer->name));
$PAGE->set_heading(format_string($course->fullname));

// Only enrolled users get a licence; site administrators are not offered one through their bypass.
$cangetlicense = !isguestuser() && is_enrolled($context, $USER, 'mod/spotplayer:getlicense', true);
$canviewlicenses = has_capability('mod/spotplayer:viewlicenses', $context);
$canmanagelicenses = $canviewlicenses && has_capability('mod/spotplayer:managelicenses', $context);
$manager = new \mod_spotplayer\local\license_manager();
$action = optional_param('action', '', PARAM_ALPHA);

// Download the licence list.
$download = $canviewlicenses ? optional_param('download', '', PARAM_ALPHA) : '';
if ($download !== '') {
    $table = new \mod_spotplayer\table\activity_licenses($spotplayer, $context, false, $download);
    $table->define_baseurl($pageurl);
    $table->out(0, false);
    die();
}

// Request the licence of the current user.
if ($cangetlicense && $action === 'getlicense' && data_submitted() && confirm_sesskey()) {
    try {
        $manager->issue($spotplayer, $USER->id);
        redirect($pageurl, get_string('licensecreated', 'mod_spotplayer'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (moodle_exception $e) {
        // The message can contain text returned by SpotPlayer; notifications are not escaped.
        redirect($pageurl, s($e->getMessage()), null, \core\output\notification::NOTIFY_ERROR);
    }
}

// Create the licence of a student.
if ($canmanagelicenses && $action === 'issuefor' && data_submitted() && confirm_sesskey()) {
    $userid = required_param('userid', PARAM_INT);
    $force = optional_param('force', 0, PARAM_BOOL);
    try {
        $manager->issue_for($spotplayer, $context, $userid, (bool) $force);
        $name = fullname(core_user::get_user($userid, '*', MUST_EXIST));
        $message = s(get_string('licensecreatedfor', 'mod_spotplayer', $name));
        redirect($pageurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (moodle_exception $e) {
        redirect($pageurl, s($e->getMessage()), null, \core\output\notification::NOTIFY_ERROR);
    }
}

// Create the licences of all students without one, in the background, after confirmation.
if ($canmanagelicenses && $action === 'bulkissueconfirm' && data_submitted() && confirm_sesskey()) {
    $task = new \mod_spotplayer\task\issue_licenses();
    $task->set_custom_data(['cmid' => $cm->id]);
    $task->set_userid($USER->id);
    \core\task\manager::queue_adhoc_task($task, true);
    redirect($pageurl, get_string('bulkissue_queued', 'mod_spotplayer'), null, \core\output\notification::NOTIFY_SUCCESS);
}
if ($canmanagelicenses && $action === 'bulkissue') {
    $summary = \mod_spotplayer\table\activity_licenses::summary($spotplayer, $context);
    echo $OUTPUT->header();
    $confirmurl = new moodle_url($pageurl, ['action' => 'bulkissueconfirm']);
    echo $OUTPUT->confirm(
        get_string('bulkissue_confirm', 'mod_spotplayer', $summary['none'] + $summary['failed']),
        new single_button($confirmurl, get_string('bulkissue', 'mod_spotplayer'), 'post', single_button::BUTTON_PRIMARY),
        $pageurl
    );
    echo $OUTPUT->footer();
    die();
}

$event = \mod_spotplayer\event\course_module_viewed::create([
    'objectid' => $spotplayer->id,
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('spotplayer', $spotplayer);
$event->trigger();

$completion = new completion_info($course);
$completion->set_module_viewed($cm);

echo $OUTPUT->header();

if ($cangetlicense) {
    $licence = $manager->get_license($USER->id, $spotplayer->spcourseid);
    $panel = new \mod_spotplayer\output\license_panel($spotplayer, $cm, $USER->id, $licence);
    echo $OUTPUT->render($panel);
    $PAGE->requires->js_call_amd('mod_spotplayer/license_panel', 'init');
    $PAGE->requires->js_amd_inline("require(['core/copy_to_clipboard']);");
} else if (!$canviewlicenses) {
    echo $OUTPUT->notification(get_string('cannotgetlicense', 'mod_spotplayer'), \core\output\notification::NOTIFY_INFO);
}

// Licences of the students, for teachers.
if ($canviewlicenses) {
    echo $OUTPUT->heading(get_string('licenses', 'mod_spotplayer'), 3);
    $summary = \mod_spotplayer\table\activity_licenses::summary($spotplayer, $context);
    if ($summary['students'] === 0) {
        echo $OUTPUT->notification(get_string('nostudents', 'mod_spotplayer'), \core\output\notification::NOTIFY_INFO);
    } else {
        echo $OUTPUT->render_from_template('mod_spotplayer/summary', ['items' => [
            ['label' => get_string('summary_students', 'mod_spotplayer'), 'value' => $summary['students']],
            ['label' => get_string('summary_issued', 'mod_spotplayer'), 'value' => $summary['issued']],
            ['label' => get_string('summary_none', 'mod_spotplayer'), 'value' => $summary['none']],
            ['label' => get_string('summary_failed', 'mod_spotplayer'), 'value' => $summary['failed']],
            ['label' => get_string('summary_unknown', 'mod_spotplayer'), 'value' => $summary['unknown']],
        ]]);
        if (\mod_spotplayer\task\issue_licenses::is_queued($cm->id)) {
            echo $OUTPUT->notification(get_string('bulkissue_running', 'mod_spotplayer'), \core\output\notification::NOTIFY_INFO);
        } else if ($canmanagelicenses && $summary['none'] + $summary['failed'] > 0) {
            $bulkurl = new moodle_url($pageurl, ['action' => 'bulkissue']);
            echo html_writer::div(
                html_writer::link($bulkurl, get_string('bulkissue', 'mod_spotplayer'), ['class' => 'btn btn-secondary']),
                'mb-3'
            );
        }
        $table = new \mod_spotplayer\table\activity_licenses($spotplayer, $context, $canmanagelicenses);
        $table->define_baseurl($pageurl);
        $table->out(50, false);
    }
    $revokeinfo = new \core\output\notification(
        get_string('revokeinfo_desc', 'mod_spotplayer'),
        \core\output\notification::NOTIFY_INFO
    );
    $revokeinfo->set_extra_classes(['mb-0', 'mt-4']);
    echo $OUTPUT->render($revokeinfo);
}

echo $OUTPUT->footer();
