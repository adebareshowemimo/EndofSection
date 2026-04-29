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
 * "Continue" CTA endpoint: records the click and redirects to the next section.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
require_sesskey();

$cm = get_coursemodule_from_id('endofsection', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$instance = $DB->get_record('endofsection', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/endofsection:view', $context);

$cminfo = cm_info::create($cm);
$manager = new \mod_endofsection\local\sectionflow_manager($course, $cminfo, $instance, $USER);

// Server-side enforcement of the lock — if a learner crafts the URL directly
// while required activities remain incomplete, send them back to the section
// page with an error notice instead of recording a click.
if (!empty($instance->lockcontinue) && !empty($manager->get_incomplete_required_activities())) {
    $sectionurl = new moodle_url('/course/section.php',
        ['id' => $manager->get_current_section()->id]);
    redirect(
        $sectionurl,
        get_string('lockedmessage', 'mod_endofsection'),
        null,
        \core\output\notification::NOTIFY_WARNING
    );
}

$manager->record_continue_click();

$event = \mod_endofsection\event\continue_clicked::create([
    'objectid' => $instance->id,
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('endofsection', $instance);
$event->trigger();

$nexturl = $manager->get_next_activity_url();
if (!$nexturl) {
    $nexturl = new moodle_url('/course/view.php', ['id' => $course->id]);
}

redirect($nexturl);
