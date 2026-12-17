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

namespace mod_endofsection;

use advanced_testcase;
use completion_completion;
use context_course;
use core\hook\output\before_footer_html_generation;
use mod_endofsection\local\celebrations;
use moodle_url;

/**
 * Tests the course homepage completion celebration.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_endofsection\local\celebrations
 */
final class celebrations_test extends advanced_testcase {
    /**
     * Verify repeat visits, page scope, and the activity's confetti setting.
     */
    public function test_completed_course_homepage_celebrates_on_each_visit(): void {
        global $CFG, $DB, $PAGE;

        $this->resetAfterTest();
        require_once($CFG->libdir . '/completionlib.php');
        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $learner = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($learner);
        $instanceid = $DB->insert_record('endofsection', [
            'course' => $course->id,
            'name' => 'Section Flow',
            'showconfetti' => 1,
        ]);

        $homepage = new moodle_url('/course/view.php', ['id' => $course->id]);
        $section = new moodle_url('/course/view.php', ['id' => $course->id, 'section' => 1]);
        $hook = new before_footer_html_generation($this->createMock(\renderer_base::class));
        $originalpage = $PAGE;
        try {
            $PAGE = (object) [
                'course' => $course,
                'context' => context_course::instance($course->id),
                'url' => $homepage,
            ];
            $this->assert_celebration_scheduled($hook, false);

            // Use Moodle's API so the newly completed state replaces the cached incomplete state.
            $testpage = $PAGE;
            $PAGE = $originalpage;
            $completion = new completion_completion([
                'course' => $course->id,
                'userid' => $learner->id,
            ]);
            $completion->mark_complete();
            unset_user_preference(celebrations::PREFERENCE);
            $PAGE = $testpage;

            $this->assert_celebration_scheduled($hook, true);
            $this->assert_celebration_scheduled($hook, true);
            $this->assertSame('{}', get_user_preferences(celebrations::PREFERENCE, '{}'));

            $PAGE->url = $section;
            $this->assert_celebration_scheduled($hook, false);

            $PAGE->url = $homepage;
            $DB->set_field('endofsection', 'showconfetti', 0, ['id' => $instanceid]);
            $this->assert_celebration_scheduled($hook, false);
        } finally {
            $PAGE = $originalpage;
        }
    }

    /**
     * Verify the AMD call queued for a fresh page load.
     *
     * @param before_footer_html_generation $hook Footer hook
     * @param bool $expected Whether the confetti module should be called
     */
    private function assert_celebration_scheduled(before_footer_html_generation $hook, bool $expected): void {
        global $PAGE;

        $PAGE->requires = new class {
            /** @var array AMD calls queued for this page. */
            public array $calls = [];

            /**
             * Capture an AMD call.
             *
             * @param string $module AMD module name
             * @param string $function Exported function name
             */
            public function js_call_amd(string $module, string $function): void {
                $this->calls[] = [$module, $function];
            }
        };
        celebrations::before_footer($hook);
        $this->assertSame($expected ? [['mod_endofsection/sectionflow', 'celebrate']] : [], $PAGE->requires->calls);
    }
}
