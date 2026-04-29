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
 * Restore steps for mod_endofsection.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restore the activity structure produced by backup_endofsection_stepslib.
 */
class restore_endofsection_activity_structure_step extends restore_activity_structure_step {

    /**
     * Declare the elements we know how to process.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('endofsection', '/activity/endofsection');
        if ($userinfo) {
            $paths[] = new restore_path_element('endofsection_attempt', '/activity/endofsection/attempts/attempt');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore an activity instance.
     *
     * @param array|object $data
     */
    protected function process_endofsection($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->course = $this->get_courseid();
        $data->timecreated = $this->apply_date_offset($data->timecreated ?? time());
        $data->timemodified = $this->apply_date_offset($data->timemodified ?? time());

        $newid = $DB->insert_record('endofsection', $data);
        $this->apply_activity_instance($newid);
        $this->set_mapping('endofsection', $oldid, $newid);
    }

    /**
     * Restore an attempt row.
     *
     * @param array|object $data
     */
    protected function process_endofsection_attempt($data) {
        global $DB;

        $data = (object)$data;
        $data->sectionflowid = $this->get_new_parentid('endofsection');
        $data->courseid = $this->get_courseid();
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!empty($data->firstviewed)) {
            $data->firstviewed = $this->apply_date_offset($data->firstviewed);
        }
        if (!empty($data->lastviewed)) {
            $data->lastviewed = $this->apply_date_offset($data->lastviewed);
        }
        if (!empty($data->timecompleted)) {
            $data->timecompleted = $this->apply_date_offset($data->timecompleted);
        }
        $data->timemodified = $this->apply_date_offset($data->timemodified ?? time());

        $DB->insert_record('endofsection_attempts', $data);
    }

    /**
     * Activity-end hook. Nothing to do for MVP.
     */
    protected function after_execute() {
    }
}
