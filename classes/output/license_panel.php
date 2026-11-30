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

namespace mod_spotplayer\output;

use mod_spotplayer\local\license_manager;

/**
 * The licence panel a student sees on the activity page.
 *
 * Shows the request button until the licence exists, then the licence key, the app downloads and the
 * web player. Only ever built for the licence owner.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class license_panel implements \renderable, \templatable {
    /** @var string SpotPlayer application domain used when no rebranding domain is set. */
    public const DEFAULT_DOMAIN = 'app.spotplayer.ir';

    /** @var \stdClass Activity instance. */
    private \stdClass $spotplayer;

    /** @var \cm_info Course module. */
    private \cm_info $cm;

    /** @var int The student. */
    private int $userid;

    /** @var \stdClass|null The student's licence for the SpotPlayer course, if any. */
    private ?\stdClass $licence;

    /**
     * Constructor.
     *
     * @param \stdClass $spotplayer Activity instance.
     * @param \cm_info $cm Course module.
     * @param int $userid The student, who must be the current user when rendered on a page.
     * @param \stdClass|null $licence The student's licence record for this SpotPlayer course.
     */
    public function __construct(\stdClass $spotplayer, \cm_info $cm, int $userid, ?\stdClass $licence) {
        $this->spotplayer = $spotplayer;
        $this->cm = $cm;
        $this->userid = $userid;
        $this->licence = $licence;
    }

    /**
     * The SpotPlayer application domain: the rebranding domain if set.
     *
     * @return string
     */
    public static function app_domain(): string {
        $domain = trim((string) get_config('mod_spotplayer', 'domain'));
        return $domain !== '' ? $domain : self::DEFAULT_DOMAIN;
    }

    /**
     * Data for the mod_spotplayer/license_panel template.
     *
     * @param \renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $issued = $this->licence && $this->licence->status == license_manager::STATUS_ISSUED;
        $failed = $this->licence && $this->licence->status == license_manager::STATUS_FAILED;

        $field = $this->spotplayer->watermarkfield ?? license_manager::WATERMARK_FIELDS[0];
        $watermark = $issued ? $this->licence->watermark : license_manager::watermark_text($field, $this->userid);

        $data = [
            'cmid' => $this->cm->id,
            'issued' => $issued,
            'failed' => $failed,
            // Unknown outcome or interrupted request: SpotPlayer may have created the licence, staff decide.
            'pending' => !$issued && !$failed && $this->licence !== null,
            'canrequest' => !$issued && ($this->licence === null || $failed) && $watermark !== '',
            'nowatermarkshown' => !$issued && ($this->licence === null || $failed) && $watermark === '',
            'watermarkfieldname' => get_string('watermarkfield_' . $field, 'mod_spotplayer'),
            'watermarkvalue' => $watermark,
            'actionurl' => (new \moodle_url('/mod/spotplayer/view.php', ['id' => $this->cm->id]))->out(false),
            'sesskey' => sesskey(),
            'lasterror' => $failed ? (string) $this->licence->lasterror : '',
        ];
        $fieldname = $data['watermarkfieldname'];
        $data['intro'] = get_string('getlicense_intro', 'mod_spotplayer', (object) ['field' => $fieldname, 'value' => $watermark]);
        $data['nowatermark'] = get_string('getlicense_nowatermark', 'mod_spotplayer', $fieldname);

        if ($issued) {
            $domain = self::app_domain();
            $data += [
                'licensekey' => $this->licence->licensekey,
                'test' => (bool) $this->licence->test,
                'webplayer' => (bool) $this->spotplayer->webplayer,
                'spcourseid' => $this->licence->spcourseid,
                'appsurl' => 'https://' . $domain . '/player/?f=js&l=' . $this->licence->licenseid,
                'playerscript' => 'https://' . $domain . '/assets/js/app-api.js',
                'cookieurl' => (new \moodle_url('/mod/spotplayer/x.php'))->out(false),
            ];
        }

        return $data;
    }
}
