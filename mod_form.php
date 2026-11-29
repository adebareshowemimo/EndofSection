<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Instance form for Section Flow.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Section Flow instance creation/edit form.
 */
class mod_endofsection_mod_form extends moodleform_mod {

    /**
     * Define form structure.
     */
    public function definition() {
        $mform = $this->_form;

        // General header.
        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        // Suggest a default name when adding a new instance.
        if (empty($this->_instance)) {
            $sectionnum = $this->get_default_section_number();
            if ($sectionnum !== null) {
                $mform->setDefault('name', get_string('defaultname', 'mod_endofsection', $sectionnum));
            }
        }

        $this->standard_intro_elements();

        // "When the section is complete" header + text fields.
        $mform->addElement('header', 'contentheader_complete', get_string('contentheader_complete', 'mod_endofsection'));
        $mform->setExpanded('contentheader_complete', true);

        $mform->addElement('text', 'customtitle', get_string('customtitle', 'mod_endofsection'), ['size' => '64']);
        $mform->setType('customtitle', PARAM_TEXT);
        $mform->addHelpButton('customtitle', 'customtitle', 'mod_endofsection');
        $mform->setDefault('customtitle', get_string('defaultcustomtitle', 'mod_endofsection'));

        $mform->addElement(
            'editor',
            'custommessage_editor',
            get_string('custommessage', 'mod_endofsection'),
            null,
            $this->get_editor_options()
        );
        $mform->setType('custommessage_editor', PARAM_RAW);
        $mform->addHelpButton('custommessage_editor', 'custommessage', 'mod_endofsection');

        // "When the section is in progress" header + text fields.
        $mform->addElement('header', 'contentheader_incomplete', get_string('contentheader_incomplete', 'mod_endofsection'));
        $mform->setExpanded('contentheader_incomplete', false);

        $mform->addElement('text', 'incompletetitle', get_string('incompletetitle', 'mod_endofsection'), ['size' => '64']);
        $mform->setType('incompletetitle', PARAM_TEXT);
        $mform->addHelpButton('incompletetitle', 'incompletetitle', 'mod_endofsection');
        $mform->setDefault('incompletetitle', get_string('defaultincompletetitle', 'mod_endofsection'));

        $mform->addElement(
            'editor',
            'incompletemessage_editor',
            get_string('incompletemessage', 'mod_endofsection'),
            null,
            $this->get_editor_options()
        );
        $mform->setType('incompletemessage_editor', PARAM_RAW);
        $mform->addHelpButton('incompletemessage_editor', 'incompletemessage', 'mod_endofsection');

        // Display options.
        $mform->addElement('header', 'displaysettings', get_string('displaysettings', 'mod_endofsection'));

        $mform->addElement('advcheckbox', 'hidewhenincomplete', get_string('hidewhenincomplete', 'mod_endofsection'));
        $mform->addHelpButton('hidewhenincomplete', 'hidewhenincomplete', 'mod_endofsection');
        $mform->setDefault('hidewhenincomplete', 0);

        $mform->addElement('text', 'buttontext', get_string('buttontext', 'mod_endofsection'), ['size' => '64']);
        $mform->setType('buttontext', PARAM_TEXT);
        $mform->addHelpButton('buttontext', 'buttontext', 'mod_endofsection');
        $mform->setDefault('buttontext', get_string('defaultbuttontext', 'mod_endofsection'));

        $mform->addElement('advcheckbox', 'showprogress', get_string('showprogress', 'mod_endofsection'));
        $mform->addHelpButton('showprogress', 'showprogress', 'mod_endofsection');
        $mform->setDefault('showprogress', 1);

        $mform->addElement('advcheckbox', 'shownextsectioninfo', get_string('shownextsectioninfo', 'mod_endofsection'));
        $mform->addHelpButton('shownextsectioninfo', 'shownextsectioninfo', 'mod_endofsection');
        $mform->setDefault('shownextsectioninfo', 1);

        $mform->addElement('advcheckbox', 'showcompleteditems', get_string('showcompleteditems', 'mod_endofsection'));
        $mform->addHelpButton('showcompleteditems', 'showcompleteditems', 'mod_endofsection');
        $mform->setDefault('showcompleteditems', 1);

        $mform->addElement(
            'select',
            'activityscope',
            get_string('activityscope', 'mod_endofsection'),
            [
                'current_section' => get_string('activityscope_currentsection', 'mod_endofsection'),
                'course' => get_string('activityscope_course', 'mod_endofsection'),
            ]
        );
        $mform->addHelpButton('activityscope', 'activityscope', 'mod_endofsection');
        $mform->setDefault('activityscope', 'current_section');

        $mform->addElement('advcheckbox', 'showconfetti', get_string('showconfetti', 'mod_endofsection'));
        $mform->addHelpButton('showconfetti', 'showconfetti', 'mod_endofsection');
        $mform->setDefault('showconfetti', 1);

        $mform->addElement('advcheckbox', 'autodetectnext', get_string('autodetectnext', 'mod_endofsection'));
        $mform->addHelpButton('autodetectnext', 'autodetectnext', 'mod_endofsection');
        $mform->setDefault('autodetectnext', 1);

        $mform->addElement('advcheckbox', 'lockcontinue', get_string('lockcontinue', 'mod_endofsection'));
        $mform->addHelpButton('lockcontinue', 'lockcontinue', 'mod_endofsection');
        $mform->setDefault('lockcontinue', 1);

        // Standard course module elements (visibility, completion, restrict access, etc.).
        $this->standard_coursemodule_elements();

        $this->add_action_buttons();
    }

    /**
     * Pre-process loaded data: convert custommessage to editor format.
     *
     * @param array|stdClass $defaultvalues
     */
    public function data_preprocessing(&$defaultvalues) {
        if (is_array($defaultvalues)) {
            $defaultvalues = (array)$defaultvalues;
        }

        $defaultvalues = (array)$defaultvalues;

        $custommessage = $defaultvalues['custommessage'] ?? get_string('defaultcustommessage', 'mod_endofsection');
        $custommessageformat = $defaultvalues['custommessageformat'] ?? FORMAT_HTML;
        $defaultvalues['custommessage_editor'] = [
            'text' => $custommessage,
            'format' => (int)$custommessageformat,
        ];

        $incompletemessage = $defaultvalues['incompletemessage']
            ?? get_string('defaultincompletemessage', 'mod_endofsection');
        $incompletemessageformat = $defaultvalues['incompletemessageformat'] ?? FORMAT_HTML;
        $defaultvalues['incompletemessage_editor'] = [
            'text' => $incompletemessage,
            'format' => (int)$incompletemessageformat,
        ];
    }

    /**
     * Post-process submitted data: collapse the editor field back to text + format.
     *
     * @param stdClass $data
     * @return stdClass
     */
    public function get_data() {
        $data = parent::get_data();
        if (!$data) {
            return $data;
        }
        if (isset($data->custommessage_editor) && is_array($data->custommessage_editor)) {
            $data->custommessage = $data->custommessage_editor['text'] ?? '';
            $data->custommessageformat = (int)($data->custommessage_editor['format'] ?? FORMAT_HTML);
        }
        if (isset($data->incompletemessage_editor) && is_array($data->incompletemessage_editor)) {
            $data->incompletemessage = $data->incompletemessage_editor['text'] ?? '';
            $data->incompletemessageformat = (int)($data->incompletemessage_editor['format'] ?? FORMAT_HTML);
        }
        return $data;
    }

    /**
     * Editor options for the custom message editor.
     *
     * @return array
     */
    protected function get_editor_options(): array {
        return [
            'maxfiles' => 0,
            'noclean' => true,
            'context' => $this->context ?? context_system::instance(),
            'subdirs' => false,
        ];
    }

    /**
     * Detect the section number this activity is being added to.
     *
     * @return int|null
     */
    protected function get_default_section_number(): ?int {
        $section = optional_param('section', null, PARAM_INT);
        return $section !== null ? $section : null;
    }
}
