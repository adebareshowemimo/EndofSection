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
 * Lists every Section Flow instance in a given course.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);

$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
require_course_login($course, true);

$PAGE->set_url('/mod/endofsection/index.php', ['id' => $id]);
$PAGE->set_title(format_string($course->fullname));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context(context_course::instance($course->id));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'mod_endofsection'));

$instances = get_all_instances_in_course('endofsection', $course);

if (empty($instances)) {
    echo $OUTPUT->notification(get_string('nosectionflows', 'mod_endofsection'));
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->head = [get_string('sectionname'), get_string('name')];
$table->align = ['left', 'left'];

foreach ($instances as $instance) {
    if (!$instance->visible) {
        continue;
    }
    $cm = get_coursemodule_from_instance('endofsection', $instance->id, $course->id);
    $link = html_writer::link(
        new moodle_url('/mod/endofsection/view.php', ['id' => $cm->id]),
        format_string($instance->name)
    );
    $table->data[] = [
        get_section_name($course, $instance->section),
        $link,
    ];
}

echo html_writer::table($table);
echo $OUTPUT->footer();
