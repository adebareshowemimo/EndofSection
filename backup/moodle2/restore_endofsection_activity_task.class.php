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
 * Restore task for mod_endofsection.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/endofsection/backup/moodle2/restore_endofsection_stepslib.php');

/**
 * Top-level restore task for the activity.
 */
class restore_endofsection_activity_task extends restore_activity_task {

    /**
     * No instance-specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Register the restore step.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_endofsection_activity_structure_step('endofsection_structure', 'endofsection.xml'));
    }

    /**
     * Define content areas the file processor should rewrite. None for MVP.
     *
     * @return array
     */
    public static function define_decode_contents() {
        return [];
    }

    /**
     * Register internal-link decoders. None for MVP.
     *
     * @return array
     */
    public static function define_decode_rules() {
        return [];
    }

    /**
     * Register restore log rules. None for MVP.
     *
     * @return array
     */
    public static function define_restore_log_rules() {
        return [];
    }
}
