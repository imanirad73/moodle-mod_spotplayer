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

use mod_spotplayer\local\license_manager;

/**
 * Status and SpotPlayer panel columns shared by the licence tables.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class status_column {
    /**
     * Licence status, with the last error of an unsuccessful request and a test licence mark.
     *
     * @param \stdClass $row Row with status (null if no licence), test and lasterror.
     * @param bool $download Plain text for a download.
     * @return string
     */
    public static function format(\stdClass $row, bool $download): string {
        if ($row->status === null) {
            return get_string('status_none', 'mod_spotplayer');
        }
        $status = (int) $row->status;
        if ($status === license_manager::STATUS_ISSUED) {
            $text = get_string(empty($row->test) ? 'status_issued' : 'status_issued_test', 'mod_spotplayer');
            return $download ? $text : s($text);
        }

        if ($status === license_manager::STATUS_FAILED) {
            $key = 'status_failed';
            $badge = 'badge bg-danger badge-danger';
        } else {
            // An unknown outcome, or a request interrupted before the answer.
            $key = 'status_unknown';
            $badge = 'badge bg-warning badge-warning text-dark';
        }
        $text = get_string($key, 'mod_spotplayer');
        $error = trim((string) ($row->lasterror ?? ''));
        if ($download) {
            return $error === '' ? $text : get_string(
                'status_witherror',
                'mod_spotplayer',
                (object) ['status' => $text, 'error' => $error]
            );
        }
        $html = \html_writer::span(s($text), $badge);
        if ($error !== '') {
            $html .= \html_writer::div(\html_writer::tag('small', s($error)), 'text-muted');
        }
        return $html;
    }

    /**
     * Link to the licence in the SpotPlayer panel.
     *
     * @param \stdClass $row Row with licenseid.
     * @param bool $download The URL as text for a download.
     * @param string $username Name of the licence owner, for screen readers.
     * @return string
     */
    public static function panel_link(\stdClass $row, bool $download, string $username = ''): string {
        if (empty($row->licenseid)) {
            return '';
        }
        try {
            $url = license_manager::panel_url($row->licenseid);
        } catch (\moodle_exception $e) {
            // A malformed id must not break the whole list.
            return '';
        }
        if ($download) {
            return $url;
        }
        $label = $username === '' ? get_string('openinpanel', 'mod_spotplayer')
            : get_string('openinpanelfor', 'mod_spotplayer', $username);
        return \html_writer::link($url, get_string('openinpanel', 'mod_spotplayer'), [
            'target' => '_blank',
            'rel' => 'noopener noreferrer',
            'aria-label' => get_string('newwindowlabel', 'mod_spotplayer', $label),
        ]);
    }
}
