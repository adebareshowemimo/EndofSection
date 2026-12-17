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
 * Completion celebrations for Section Flow.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_endofsection\local;

use core\event\course_completed;
use core\event\course_module_completion_updated;
use core\hook\output\before_footer_html_generation;
use core\lock\lock_config;
use moodle_url;

/**
 * Queue milestone celebrations and celebrate completed courses on the homepage.
 */
final class celebrations {
    /** @var string Moodle user preference for pending and displayed celebrations. */
    public const PREFERENCE = 'mod_endofsection_celebrations';

    /**
     * Queue newly completed chapters and sections that use Section Flow celebrations.
     *
     * @param course_module_completion_updated $event Completion event
     */
    public static function activity_completed(course_module_completion_updated $event): void {
        global $DB;

        $data = $event->get_data();
        $completion = $event->get_record_snapshot('course_modules_completion', $data['objectid']);
        if (!in_array((int) $completion->completionstate, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true)) {
            return;
        }

        $courseid = (int) $data['courseid'];
        $instances = $DB->get_records('endofsection', ['course' => $courseid, 'showconfetti' => 1]);
        if (!$instances) {
            return;
        }

        $userid = (int) $data['relateduserid'];
        $modinfo = get_fast_modinfo($courseid, $userid);
        $completed = $modinfo->get_cms()[$data['contextinstanceid']] ?? null;
        if (!$completed || !$completed->completion || $completed->modname === 'endofsection') {
            return;
        }

        $path = [];
        $section = $completed->get_section_info();
        while ($section && !isset($path[$section->id])) {
            $path[$section->id] = $section;
            $section = $section->is_delegated() ? $section->get_component_instance()?->get_parent_section() : null;
        }

        $enabled = [];
        foreach ($modinfo->get_instances_of('endofsection') as $cm) {
            if (isset($path[$cm->section], $instances[$cm->instance]) && $cm->visible && !$cm->is_stealth()) {
                $enabled[$cm->section] = $cm;
            }
        }
        if (!$enabled) {
            return;
        }

        $milestones = [];
        $manager = null;
        foreach (array_reverse($path, true) as $section) {
            if (!$manager && isset($enabled[$section->id])) {
                $cm = $enabled[$section->id];
                $manager = new sectionflow_manager(
                    $modinfo->get_course(),
                    $cm,
                    $instances[$cm->instance],
                    (object) ['id' => $userid]
                );
            }
            if ($manager && $manager->is_section_fully_complete((int) $section->section, $completed->id)) {
                $milestones[] = 'section-' . $section->id;
            }
        }
        if ($milestones) {
            self::update($userid, $courseid, $milestones);
        }
    }

    /**
     * Queue a celebration when Moodle records course completion.
     *
     * @param course_completed $event Completion event
     */
    public static function course_completed(course_completed $event): void {
        global $DB;

        if ($DB->record_exists('endofsection', ['course' => $event->courseid, 'showconfetti' => 1])) {
            self::update((int) $event->relateduserid, (int) $event->courseid, ['course']);
        }
    }

    /**
     * Play one animation for pending milestones or a completed course homepage.
     *
     * @param before_footer_html_generation $hook Output hook
     */
    public static function before_footer(before_footer_html_generation $hook): void {
        global $PAGE, $USER;

        if (
            !isloggedin() || isguestuser() || $PAGE->course->id == SITEID ||
            !in_array($PAGE->context->contextlevel, [CONTEXT_COURSE, CONTEXT_MODULE], true)
        ) {
            return;
        }

        $courseid = (int) $PAGE->course->id;
        $saved = json_decode(get_user_preferences(self::PREFERENCE, '{}'), true);
        $pending = in_array(true, $saved[$courseid] ?? [], true) && self::update((int) $USER->id, $courseid);
        if ($pending || self::is_completed_course_homepage()) {
            $PAGE->requires->js_call_amd('mod_endofsection/sectionflow', 'celebrate');
        }
    }

    /**
     * Check whether the learner is on the homepage of a completed course with confetti enabled.
     *
     * @return bool Whether to celebrate course completion on this visit
     */
    private static function is_completed_course_homepage(): bool {
        global $CFG, $DB, $PAGE, $USER;

        if (
            $PAGE->context->contextlevel !== CONTEXT_COURSE ||
            !$PAGE->url->compare(new moodle_url('/course/view.php'), URL_MATCH_BASE) ||
            $PAGE->url->get_param('section') !== null ||
            !$DB->record_exists('endofsection', ['course' => $PAGE->course->id, 'showconfetti' => 1])
        ) {
            return false;
        }

        require_once($CFG->libdir . '/completionlib.php');
        $completion = new \completion_info($PAGE->course);
        return $completion->is_enabled() && $completion->is_course_complete($USER->id);
    }

    /**
     * Queue previously unrecorded milestones, or consume all pending milestones for a course.
     *
     * @param int $userid Learner ID
     * @param int $courseid Course ID
     * @param string[] $milestones Milestones to queue, or an empty array to consume pending milestones
     * @return bool Whether a celebration was consumed
     */
    private static function update(int $userid, int $courseid, array $milestones = []): bool {
        global $DB;

        $lock = lock_config::get_lock_factory('mod_endofsection')->get_lock('celebrations-' . $userid, 5);
        if (!$lock) {
            return false;
        }
        try {
            $records = json_decode($DB->get_field('user_preferences', 'value', [
                'userid' => $userid,
                'name' => self::PREFERENCE,
            ]) ?: '{}', true) ?? [];
            $course = $records[$courseid] ?? [];
            if ($milestones) {
                $updated = $course + array_fill_keys($milestones, true);
            } else {
                $updated = array_fill_keys(array_keys($course), false);
            }
            if ($updated === $course) {
                return false;
            }
            $records[$courseid] = $updated;
            set_user_preference(self::PREFERENCE, json_encode($records), $userid);
            return !$milestones;
        } finally {
            $lock->release();
        }
    }
}
