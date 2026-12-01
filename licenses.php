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
 * Site-wide list of SpotPlayer licences (site administrators only).
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$notenrolled = optional_param('notenrolled', 0, PARAM_BOOL);
$download = optional_param('download', '', PARAM_ALPHA);

$pageurl = new moodle_url('/mod/spotplayer/licenses.php', $notenrolled ? ['notenrolled' => 1] : []);
admin_externalpage_setup('mod_spotplayer_licenses', '', null, $pageurl);

$table = new \mod_spotplayer\table\site_licenses((bool) $notenrolled, $download);
$table->define_baseurl($pageurl);
if ($download !== '') {
    $table->out(0, false);
    die();
}

// Record an existing SpotPlayer licence for a user.
$importform = new \mod_spotplayer\form\import_license($pageurl);
if ($data = $importform->get_data()) {
    try {
        (new \mod_spotplayer\local\license_manager())->import((int) $data->userid, $data->licenseid, $data->spcourseid);
        redirect($pageurl, get_string('importdone', 'mod_spotplayer'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (moodle_exception $e) {
        // The message can contain text returned by SpotPlayer; notifications are not escaped.
        redirect($pageurl, s($e->getMessage()), null, \core\output\notification::NOTIFY_ERROR);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('sitelicenses', 'mod_spotplayer'));
echo $OUTPUT->notification(get_string('revokeinfo_site_desc', 'mod_spotplayer'), \core\output\notification::NOTIFY_INFO);

$filterurl = new moodle_url('/mod/spotplayer/licenses.php', $notenrolled ? [] : ['notenrolled' => 1]);
$filterlabel = get_string($notenrolled ? 'filter_all' : 'filter_notenrolled', 'mod_spotplayer');
echo html_writer::div(html_writer::link($filterurl, $filterlabel, ['class' => 'btn btn-secondary']), 'mb-3');

$table->out(50, false);

echo html_writer::start_div('mod_spotplayer-import');
$importform->display();
echo html_writer::end_div();

echo $OUTPUT->footer();
