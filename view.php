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
 * View page for a Section Flow activity instance.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);

$cm = get_coursemodule_from_id('endofsection', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$instance = $DB->get_record('endofsection', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/endofsection:view', $context);

$PAGE->set_url('/mod/endofsection/view.php', ['id' => $cm->id]);
$PAGE->set_context($context);
$PAGE->set_cm($cm, $course);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('incourse');

// Fire the viewed event before computing data.
$event = \mod_endofsection\event\course_module_viewed::create([
    'objectid' => $instance->id,
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('endofsection', $instance);
$event->trigger();

// Mark the activity viewed for completion.
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$cminfo = cm_info::create($cm);
$manager = new \mod_endofsection\local\sectionflow_manager($course, $cminfo, $instance, $USER);
$pagedata = $manager->get_page_data();
$manager->record_view($pagedata);

$PAGE->requires->js_call_amd('mod_endofsection/sectionflow', 'init', [[
    'showconfetti' => !empty($pagedata['showconfetti']),
    'lockcontinue' => !empty($pagedata['lockcontinue']),
    'incompleterequired' => $pagedata['incompleterequired'] ?? [],
]]);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_endofsection/sectionflow_page', $pagedata);
echo $OUTPUT->footer();
