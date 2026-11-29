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

namespace mod_spotplayer\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

use mod_spotplayer\local\api\client;

/**
 * Form to record an existing SpotPlayer licence as the licence of a user.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_license extends \moodleform {
    /**
     * Define the form elements.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'importheading', get_string('import', 'mod_spotplayer'));
        $mform->setExpanded('importheading', false);
        $mform->addElement('static', 'importintro', '', get_string('import_desc', 'mod_spotplayer'));

        $mform->addElement('autocomplete', 'userid', get_string('user'), [], [
            'ajax' => 'core_user/form_user_selector',
            'multiple' => false,
            'valuehtmlcallback' => function ($userid) {
                $user = \core_user::get_user((int) $userid);
                return $user ? s(fullname($user) . ' (' . $user->email . ')') : false;
            },
        ]);
        $mform->addRule('userid', null, 'required', null, 'client');

        $mform->addElement('text', 'licenseid', get_string('licenseid', 'mod_spotplayer'), ['size' => 30, 'dir' => 'ltr']);
        $mform->setType('licenseid', PARAM_ALPHANUM);
        $mform->addRule('licenseid', null, 'required', null, 'client');

        $mform->addElement('text', 'spcourseid', get_string('spcourseid', 'mod_spotplayer'), ['size' => 30, 'dir' => 'ltr']);
        $mform->setType('spcourseid', PARAM_ALPHANUM);
        $mform->addRule('spcourseid', null, 'required', null, 'client');

        $this->add_action_buttons(false, get_string('import', 'mod_spotplayer'));
    }

    /**
     * Check the ids.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!preg_match(client::ID_PATTERN, \core_text::strtolower(trim($data['licenseid'] ?? '')))) {
            $errors['licenseid'] = get_string('error_invalidlicenseid', 'mod_spotplayer');
        }
        if (!preg_match(client::ID_PATTERN, \core_text::strtolower(trim($data['spcourseid'] ?? '')))) {
            $errors['spcourseid'] = get_string('error_spcourseid', 'mod_spotplayer');
        }
        if (empty($data['userid']) || !\core_user::get_user((int) $data['userid'])) {
            $errors['userid'] = get_string('required');
        }
        return $errors;
    }
}
