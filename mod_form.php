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
        $errors = parent::validation($data, $files);

        if (!preg_match(self::COURSEID_PATTERN, trim($data['spcourseid'] ?? ''))) {
            $errors['spcourseid'] = get_string('error_spcourseid', 'spotplayer');
        }
        if (!preg_match(self::ACCESSLIMIT_PATTERN, trim($data['accesslimit'] ?? ''))) {
            $errors['accesslimit'] = get_string('error_accesslimit', 'spotplayer');
        }

        return $errors;
    }
}
