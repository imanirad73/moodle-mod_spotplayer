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
    /** Pattern for a SpotPlayer course id (compared in lower case). */
    public const COURSEID_PATTERN = \mod_spotplayer\local\api\client::ID_PATTERN;

    /** Pattern for a SpotPlayer access limit, e.g. 0-, 1-5 or 1,4-6,10-. */
    public const ACCESSLIMIT_PATTERN = \mod_spotplayer\local\license_manager::ACCESSLIMIT_PATTERN;

    /** @var int[] Device limit fields and their defaults; devall is the total over all kinds. */
    public const DEVICE_DEFAULTS = \mod_spotplayer\local\license_manager::DEVICE_DEFAULTS;

    /** @var int Highest device limit SpotPlayer accepts. */
    public const DEVICE_MAX = \mod_spotplayer\local\license_manager::DEVICE_MAX;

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

        $mform->addElement('header', 'spotplayersettings', get_string('spotplayersettings', 'mod_spotplayer'));

        $mform->addElement('text', 'spcourseid', get_string('spcourseid', 'mod_spotplayer'), ['size' => '30', 'dir' => 'ltr']);
        $mform->setType('spcourseid', PARAM_ALPHANUM);
        $mform->addRule('spcourseid', null, 'required', null, 'client');
        $mform->addHelpButton('spcourseid', 'spcourseid', 'mod_spotplayer');

        $mform->addElement('text', 'accesslimit', get_string('accesslimit', 'mod_spotplayer'), ['size' => '30', 'dir' => 'ltr']);
        $mform->setType('accesslimit', PARAM_RAW_TRIMMED);
        $mform->setDefault('accesslimit', '0-');
        $mform->addRule('accesslimit', null, 'required', null, 'client');
        $mform->addRule('accesslimit', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('accesslimit', 'accesslimit', 'mod_spotplayer');

        $fields = [];
        foreach (\mod_spotplayer\local\license_manager::WATERMARK_FIELDS as $field) {
            $fields[$field] = get_string('watermarkfield_' . $field, 'mod_spotplayer');
        }
        $mform->addElement('select', 'watermarkfield', get_string('watermarkfield', 'mod_spotplayer'), $fields);
        $mform->setDefault('watermarkfield', 'email');
        $mform->addHelpButton('watermarkfield', 'watermarkfield', 'mod_spotplayer');

        $mform->addElement('advcheckbox', 'webplayer', get_string('webplayer', 'mod_spotplayer'));
        $mform->setDefault('webplayer', 1);
        $mform->addHelpButton('webplayer', 'webplayer', 'mod_spotplayer');

        $mform->addElement(
            'static',
            'revokeinfo',
            get_string('revokeinfo', 'mod_spotplayer'),
            get_string('revokeinfo_desc', 'mod_spotplayer')
        );

        $mform->addElement('header', 'devicesheading', get_string('devicesheading', 'mod_spotplayer'));
        $mform->addElement('advcheckbox', 'devicelimits', get_string('devicelimits', 'mod_spotplayer'));
        $mform->setDefault('devicelimits', 0);
        $mform->addHelpButton('devicelimits', 'devicelimits', 'mod_spotplayer');
        foreach (self::DEVICE_DEFAULTS as $field => $default) {
            $mform->addElement('text', $field, get_string($field, 'mod_spotplayer'), ['size' => '3', 'dir' => 'ltr']);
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
        return array_merge(
            parent::validation($data, $files),
            self::validate_spotplayer_fields($data, (int) ($this->_instance ?? 0))
        );
    }

    /**
     * Validate the SpotPlayer fields of the form.
     *
     * @param array $data Submitted data.
     * @param int $instanceid Activity instance being edited; 0 for a new activity.
     * @return array Errors keyed by element name.
     */
    public static function validate_spotplayer_fields(array $data, int $instanceid = 0): array {
        global $DB;
        $errors = [];

        $spcourseid = core_text::strtolower(trim($data['spcourseid'] ?? ''));
        if (!preg_match(self::COURSEID_PATTERN, $spcourseid)) {
            $errors['spcourseid'] = get_string('error_spcourseid', 'mod_spotplayer');
        } else if (
            $instanceid && \mod_spotplayer\local\license_manager::has_issued_licences($instanceid)
                && $spcourseid !== $DB->get_field('spotplayer', 'spcourseid', ['id' => $instanceid])
        ) {
            // Licences belong to the SpotPlayer course; another course would let every student get a second licence.
            $errors['spcourseid'] = get_string('error_spcourselocked', 'mod_spotplayer');
        }
        $accesslimit = trim($data['accesslimit'] ?? '');
        if (!preg_match(self::ACCESSLIMIT_PATTERN, $accesslimit) || core_text::strlen($accesslimit) > 255) {
            $errors['accesslimit'] = get_string('error_accesslimit', 'mod_spotplayer');
        }

        if (!empty($data['devicelimits'])) {
            foreach (array_keys(self::DEVICE_DEFAULTS) as $field) {
                $min = $field === 'devall' ? 1 : 0;
                $value = (int) ($data[$field] ?? -1);
                if ($value < $min || $value > self::DEVICE_MAX) {
                    $range = (object) ['min' => $min, 'max' => self::DEVICE_MAX];
                    $errors[$field] = get_string('error_devicelimit', 'mod_spotplayer', $range);
                }
            }
            if (!empty($data['webplayer']) && empty($errors['devweb']) && (int) $data['devweb'] === 0) {
                $errors['devweb'] = get_string('error_webdevice', 'mod_spotplayer');
            }
        }

        return $errors;
    }
}
