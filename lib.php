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
 * Section Flow activity module API.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Declare which Moodle features the module supports.
 *
 * @param string $feature
 * @return mixed true|false|string|null
 */
function endofsection_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_GRADE_OUTCOMES:
        case FEATURE_COMPLETION_HAS_RULES:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        default:
            return null;
    }
}

/**
 * Add a Section Flow instance.
 *
 * @param stdClass $data form data
 * @param mod_endofsection_mod_form|null $mform unused
 * @return int new instance id
 */
function endofsection_add_instance($data, $mform = null) {
    global $DB;

    $now = time();
    $data->timecreated = $now;
    $data->timemodified = $now;
    $data->name = isset($data->name) ? trim($data->name) : '';

    return (int)$DB->insert_record('endofsection', $data);
}

/**
 * Update a Section Flow instance.
 *
 * @param stdClass $data form data
 * @param mod_endofsection_mod_form|null $mform unused
 * @return bool always true
 */
function endofsection_update_instance($data, $mform = null) {
    global $DB;

    $data->id = $data->instance;
    $data->timemodified = time();
    $data->name = isset($data->name) ? trim($data->name) : '';

    $DB->update_record('endofsection', $data);
    return true;
}

/**
 * Delete a Section Flow instance and its attempts.
 *
 * @param int $id instance id
 * @return bool true on success, false if record not found
 */
function endofsection_delete_instance($id) {
    global $DB;

    if (!$DB->record_exists('endofsection', ['id' => $id])) {
        return false;
    }

    $transaction = $DB->start_delegated_transaction();
    $DB->delete_records('endofsection_attempts', ['sectionflowid' => $id]);
    $DB->delete_records('endofsection', ['id' => $id]);
    $transaction->allow_commit();

    return true;
}

/**
 * Serve files for the activity. No file areas exist for MVP.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool always false (no served files)
 */
function endofsection_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    return false;
}

/**
 * Apply non-view-only cm_info adjustments — anything that affects rendering
 * outside the section page (course index, navigation, etc.) must live here
 * rather than in cm_info_view, otherwise Moodle throws a coding exception.
 *
 * @param cm_info $cm the course module being displayed
 */
function endofsection_cm_info_dynamic(cm_info $cm) {
    global $DB, $USER;

    $instance = $DB->get_record('endofsection', ['id' => $cm->instance]);
    if (!$instance) {
        // Without an instance we can't make any decisions; leave defaults.
        return;
    }

    // If the teacher chose to hide the activity until the section is complete,
    // mark it unavailable when the section still has tracked activities pending.
    if (!empty($instance->hidewhenincomplete)) {
        $course = get_course($cm->course);
        $manager = new \mod_endofsection\local\sectionflow_manager($course, $cm, $instance, $USER);
        if (!$manager->is_section_complete()) {
            // set_available(false, 0, '') hides the cm from the user with no shown reason.
            // Editing teachers / managers still see it via Moodle's standard editing UI.
            $cm->set_available(false, 0, '');
            return;
        }
    }

    // Default: hide the click-through activity link so the inline celebration
    // (rendered by endofsection_cm_info_view) is the primary representation.
    // We can't check $cm->uservisible here because the dynamic phase is what
    // computes that property; touching it from inside this callback recurses.
    $cm->set_no_view_link();
}

/**
 * Render the celebration content inline on the course section page.
 *
 * Called by Moodle when building the activity list for a section. We replace
 * the bare activity-link line with the full celebration card so learners see
 * their progress without having to click into the activity.
 *
 * @param cm_info $cm the course module being displayed
 */
function endofsection_cm_info_view(cm_info $cm) {
    global $DB, $USER, $OUTPUT, $PAGE;

    if (!$cm->uservisible) {
        return;
    }

    $instance = $DB->get_record('endofsection', ['id' => $cm->instance]);
    if (!$instance) {
        return;
    }

    $course = get_course($cm->course);
    $manager = new \mod_endofsection\local\sectionflow_manager($course, $cm, $instance, $USER);
    $data = $manager->get_page_data();

    try {
        $html = $OUTPUT->render_from_template('mod_endofsection/sectionflow_page', $data);
    } catch (Throwable $e) {
        // If rendering ever fails, fall back to the standard link rather than break the section page.
        return;
    }

    // Inject the AMD enhancement once per page even if multiple instances are on screen.
    static $jsinjected = false;
    if (!$jsinjected) {
        $PAGE->requires->js_call_amd('mod_endofsection/sectionflow', 'init', [[
            'showconfetti' => !empty($data['showconfetti']),
            'lockcontinue' => !empty($data['lockcontinue']),
            'incompleterequired' => $data['incompleterequired'] ?? [],
        ]]);
        $jsinjected = true;
    }

    $cm->set_content($html, true);
}
