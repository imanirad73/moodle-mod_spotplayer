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
 * Activity settings form for mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Activity settings form.
 */
class mod_spotplayer_mod_form extends moodleform_mod {
    /** Pattern for a SpotPlayer course id. */
    public const COURSEID_PATTERN = '/^[0-9a-f]{24}$/i';

    /** Pattern for a SpotPlayer access limit, e.g. 0-, 1-5 or 1,4-6,10-. */
    public const ACCESSLIMIT_PATTERN = '/^\d+(-\d*)?(,\d+(-\d*)?)*$/';

    /** @var int[] Device limit fields and their defaults; devall is the total over all kinds. */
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

    /**
     * Define the form elements.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements();

        $mform->addElement('header', 'spotplayersettings', get_string('spotplayersettings', 'spotplayer'));

        $mform->addElement('text', 'spcourseid', get_string('spcourseid', 'spotplayer'), ['size' => '30', 'dir' => 'ltr']);
        $mform->setType('spcourseid', PARAM_ALPHANUM);
        $mform->addRule('spcourseid', null, 'required', null, 'client');
        $mform->addHelpButton('spcourseid', 'spcourseid', 'spotplayer');

        $mform->addElement('text', 'accesslimit', get_string('accesslimit', 'spotplayer'), ['size' => '30', 'dir' => 'ltr']);
        $mform->setType('accesslimit', PARAM_RAW_TRIMMED);
        $mform->setDefault('accesslimit', '0-');
        $mform->addRule('accesslimit', null, 'required', null, 'client');
        $mform->addHelpButton('accesslimit', 'accesslimit', 'spotplayer');

        $fields = [];
        foreach (\mod_spotplayer\local\license_manager::WATERMARK_FIELDS as $field) {
            $fields[$field] = get_string('watermarkfield_' . $field, 'spotplayer');
        }
        $mform->addElement('select', 'watermarkfield', get_string('watermarkfield', 'spotplayer'), $fields);
        $mform->setDefault('watermarkfield', 'email');
        $mform->addHelpButton('watermarkfield', 'watermarkfield', 'spotplayer');

        $mform->addElement('advcheckbox', 'webplayer', get_string('webplayer', 'spotplayer'));
        $mform->setDefault('webplayer', 1);
        $mform->addHelpButton('webplayer', 'webplayer', 'spotplayer');

        $mform->addElement(
            'static',
            'revokeinfo',
            get_string('revokeinfo', 'spotplayer'),
            get_string('revokeinfo_desc', 'spotplayer')
        );

        $mform->addElement('header', 'devicesheading', get_string('devicesheading', 'spotplayer'));
        $mform->addElement('advcheckbox', 'devicelimits', get_string('devicelimits', 'spotplayer'));
        $mform->setDefault('devicelimits', 0);
        $mform->addHelpButton('devicelimits', 'devicelimits', 'spotplayer');
        foreach (self::DEVICE_DEFAULTS as $field => $default) {
            $mform->addElement('text', $field, get_string($field, 'spotplayer'), ['size' => '3', 'dir' => 'ltr']);
            $mform->setType($field, PARAM_INT);
            $mform->setDefault($field, $default);
            $mform->hideIf($field, 'devicelimits', 'notchecked');
        }

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Validate the SpotPlayer fields.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors keyed by element name.
     */
    public function validation($data, $files) {
        return array_merge(parent::validation($data, $files), self::validate_spotplayer_fields($data));
    }

    /**
     * Validate the SpotPlayer fields of the form.
     *
     * @param array $data Submitted data.
     * @return array Errors keyed by element name.
     */
    public static function validate_spotplayer_fields(array $data): array {
        $errors = [];

        if (!preg_match(self::COURSEID_PATTERN, trim($data['spcourseid'] ?? ''))) {
            $errors['spcourseid'] = get_string('error_spcourseid', 'spotplayer');
        }
        if (!preg_match(self::ACCESSLIMIT_PATTERN, trim($data['accesslimit'] ?? ''))) {
            $errors['accesslimit'] = get_string('error_accesslimit', 'spotplayer');
        }

        if (!empty($data['devicelimits'])) {
            foreach (array_keys(self::DEVICE_DEFAULTS) as $field) {
                $min = $field === 'devall' ? 1 : 0;
                $value = (int) ($data[$field] ?? -1);
                if ($value < $min || $value > self::DEVICE_MAX) {
                    $range = (object) ['min' => $min, 'max' => self::DEVICE_MAX];
                    $errors[$field] = get_string('error_devicelimit', 'spotplayer', $range);
                }
            }
            if (!empty($data['webplayer']) && empty($errors['devweb']) && (int) $data['devweb'] === 0) {
                $errors['devweb'] = get_string('error_webdevice', 'spotplayer');
            }
        }

        return $errors;
    }
}
