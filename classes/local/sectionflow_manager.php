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
 * Section Flow business logic.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_endofsection\local;

use cm_info;
use completion_info;
use moodle_url;
use section_info;
use stdClass;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/completionlib.php');

/**
 * Computes section/course/completion data for a Section Flow instance and
 * persists per-user view/click attempts.
 */
class sectionflow_manager {

    /** @var stdClass */
    protected $course;

    /** @var cm_info */
    protected $cm;

    /** @var stdClass The endofsection row. */
    protected $instance;

    /** @var stdClass */
    protected $user;

    /** @var \course_modinfo */
    protected $modinfo;

    /** @var completion_info */
    protected $completion;

    /**
     * @param stdClass $course
     * @param cm_info $cm
     * @param stdClass $instance endofsection row
     * @param stdClass $user
     */
    public function __construct(stdClass $course, cm_info $cm, stdClass $instance, stdClass $user) {
        $this->course = $course;
        $this->cm = $cm;
        $this->instance = $instance;
        $this->user = $user;
        $this->modinfo = get_fast_modinfo($course, $user->id);
        $this->completion = new completion_info($course);
    }

    /**
     * Get the real course section that holds this Section Flow activity.
     *
     * If the activity is placed inside a delegated section (e.g. mod_subsection
     * creates a child section to hold its content), walk up to the owning
     * top-level course section so all counts and labels reflect the parent.
     *
     * @return section_info
     */
    public function get_current_section(): section_info {
        $section = $this->modinfo->get_section_info_by_id($this->cm->section);
        while ($section && $section->is_delegated()) {
            $delegate = $section->get_component_instance();
            if (!$delegate) {
                break;
            }
            $parent = $delegate->get_parent_section();
            if (!$parent || (int)$parent->id === (int)$section->id) {
                break;
            }
            $section = $parent;
        }
        return $section;
    }

    /**
     * Get the visible activities to list under "What you completed".
     *
     * The instance setting `activityscope` decides what's listed:
     *  - `current_section` (default): direct activities of the current section,
     *    excluding subsection wrappers and the Section Flow itself.
     *  - `course`: every visible activity in the course, excluding subsection
     *    wrappers and the Section Flow itself.
     *
     * @return cm_info[]
     */
    public function get_section_activities(): array {
        $scope = !empty($this->instance->activityscope)
            ? (string)$this->instance->activityscope
            : 'current_section';

        if ($scope === 'course') {
            return $this->get_course_activities_flat();
        }
        return $this->get_section_activities_flat($this->get_current_section());
    }

    /**
     * Activities under a section, including any nested subsection content.
     *
     * Direct cms of the section plus the contents of any mod_subsection
     * wrapper inside it (recursively, in case a subsection contains another).
     * Subsection wrappers themselves and the Section Flow itself are skipped.
     *
     * @param section_info $section
     * @return cm_info[]
     */
    protected function get_section_activities_flat(section_info $section): array {
        return $this->collect_section_cms_recursive($section);
    }

    /**
     * Walk a section and any subsections it contains, returning every visible
     * non-wrapper cm_info. Skips subsection wrappers (in favour of their
     * nested contents), the End of Section module itself, and any other
     * endofsection instances.
     *
     * @param section_info $section
     * @param array<int,bool> $visited keyed by section id to prevent runaway loops
     * @return cm_info[]
     */
    protected function collect_section_cms_recursive(
        section_info $section,
        array &$visited = []
    ): array {
        $sectionid = (int)$section->id;
        if (isset($visited[$sectionid])) {
            return [];
        }
        $visited[$sectionid] = true;

        $sectionnum = (int)$section->section;
        $result = [];
        if (empty($this->modinfo->sections[$sectionnum])) {
            return $result;
        }
        foreach ($this->modinfo->sections[$sectionnum] as $cmid) {
            $cm = $this->modinfo->cms[$cmid];

            // If this cm wraps a delegated subsection, recurse into the child
            // section instead of counting the wrapper.
            $childsection = $this->find_delegated_section_for_cm($cm);
            if ($childsection) {
                foreach ($this->collect_section_cms_recursive($childsection, $visited) as $nested) {
                    if (!isset($result[$nested->id])) {
                        $result[$nested->id] = $nested;
                    }
                }
                continue;
            }

            if ((int)$cm->id === (int)$this->cm->id) {
                continue;
            }
            if ($cm->modname === 'endofsection' || $cm->modname === 'subsection') {
                continue;
            }
            if (!$this->is_cm_listable($cm)) {
                continue;
            }
            $result[$cm->id] = $cm;
        }
        return $result;
    }

    /**
     * If the given cm owns a delegated section (e.g. mod_subsection), return
     * that section. Otherwise null.
     *
     * @param cm_info $cm
     * @return section_info|null
     */
    protected function find_delegated_section_for_cm(cm_info $cm): ?section_info {
        $delegatedsection = $cm->get_delegated_section_info();
        if ($delegatedsection) {
            return $delegatedsection;
        }

        foreach ($this->modinfo->get_section_info_all() as $section) {
            if (!$section->is_delegated() || $section->component !== 'mod_' . $cm->modname) {
                continue;
            }
            if ((int)$section->itemid === (int)$cm->instance) {
                return $section;
            }
        }
        return null;
    }

    /**
     * True when an activity should be listed in the learner checklist.
     *
     * Access-restricted activities can be unavailable to launch now
     * ($cm->uservisible is false) but still visible on the course page as
     * locked/greyed out items. Those should remain in the checklist.
     *
     * @param cm_info $cm
     * @return bool
     */
    protected function is_cm_listable(cm_info $cm): bool {
        return $cm->uservisible || $cm->is_visible_on_course_page();
    }

    /**
     * Inline style for the hero badge, controlled by plugin settings.
     *
     * @param bool $sectioncomplete
     * @return string
     */
    protected function get_badge_style(bool $sectioncomplete): string {
        $backgroundkey = $sectioncomplete ? 'successbadgebackground' : 'progressbadgebackground';
        $textkey = $sectioncomplete ? 'successbadgetext' : 'progressbadgetext';
        $defaultbackground = $sectioncomplete ? '#22c55e' : '#f59e0b';
        $defaulttext = '#ffffff';

        $background = $this->normalise_colour(get_config('mod_endofsection', $backgroundkey), $defaultbackground);
        $text = $this->normalise_colour(get_config('mod_endofsection', $textkey), $defaulttext);

        return 'background: ' . $background . '; color: ' . $text . ';';
    }

    /**
     * Restrict configured colours to safe CSS colour values.
     *
     * @param mixed $value
     * @param string $default
     * @return string
     */
    protected function normalise_colour($value, string $default): string {
        $value = is_string($value) ? trim($value) : '';
        if (preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $value)) {
            return $value;
        }
        return $default;
    }

    /**
     * Walk a section and return its content split into ordered groups: a
     * group of direct activities (no header), then a group per subsection
     * (labelled with the subsection's name), in the section's display order.
     *
     * Direct activities that come AFTER a subsection live in their own
     * follow-up direct group, so the visual order on screen matches the
     * section page top-to-bottom.
     *
     * @param section_info $section
     * @param array<int,bool> $visited keyed by section id to prevent loops
     * @return array<int, array{name:string, issubsection:bool, items:cm_info[]}>
     */
    protected function collect_section_groups(
        section_info $section,
        array &$visited = []
    ): array {
        $sectionid = (int)$section->id;
        if (isset($visited[$sectionid])) {
            return [];
        }
        $visited[$sectionid] = true;

        $groups = [];
        $directcurrent = ['name' => '', 'issubsection' => false, 'items' => []];

        $sectionnum = (int)$section->section;
        if (empty($this->modinfo->sections[$sectionnum])) {
            return $groups;
        }

        foreach ($this->modinfo->sections[$sectionnum] as $cmid) {
            $cm = $this->modinfo->cms[$cmid];

            // Subsection wrapper — flush the direct group, then add a labelled
            // group with the nested contents flattened in subsection order.
            $childsection = $this->find_delegated_section_for_cm($cm);
            if ($childsection) {
                if (!empty($directcurrent['items'])) {
                    $groups[] = $directcurrent;
                    $directcurrent = ['name' => '', 'issubsection' => false, 'items' => []];
                }
                $childcms = [];
                foreach ($this->collect_section_groups($childsection, $visited) as $childgroup) {
                    foreach ($childgroup['items'] as $childcm) {
                        $childcms[] = $childcm;
                    }
                }
                if (!empty($childcms)) {
                    $groups[] = [
                        'name' => format_string(get_section_name($this->course, $childsection)),
                        'issubsection' => true,
                        'items' => $childcms,
                    ];
                }
                continue;
            }

            if ((int)$cm->id === (int)$this->cm->id) {
                continue;
            }
            if ($cm->modname === 'endofsection' || $cm->modname === 'subsection') {
                continue;
            }
            if (!$this->is_cm_listable($cm)) {
                continue;
            }
            $directcurrent['items'][] = $cm;
        }

        if (!empty($directcurrent['items'])) {
            $groups[] = $directcurrent;
        }

        return $groups;
    }

    /**
     * Every visible course activity, excluding wrappers and self.
     *
     * @return cm_info[]
     */
    protected function get_course_activities_flat(): array {
        $result = [];
        foreach ($this->modinfo->cms as $cm) {
            if ((int)$cm->id === (int)$this->cm->id) {
                continue;
            }
            if ($cm->modname === 'subsection') {
                continue;
            }
            if (!$this->is_cm_listable($cm)) {
                continue;
            }
            $result[$cm->id] = $cm;
        }
        return $result;
    }

    /**
     * Subset of get_section_activities() that the user has actually completed.
     *
     * Only counts modules that have completion tracking enabled.
     *
     * @return cm_info[]
     */
    public function get_completed_activities(): array {
        $completed = [];
        foreach ($this->get_section_activities() as $cm) {
            if ($cm->completion == COMPLETION_TRACKING_NONE) {
                continue;
            }
            $data = $this->completion->get_data($cm, false, $this->user->id);
            if ($this->is_completionstate_done((int)$data->completionstate)) {
                $completed[$cm->id] = $cm;
            }
        }
        return $completed;
    }

    /**
     * Course-wide progress percentage based on tracked completed activities.
     *
     * @return float 0.0..100.0 (1 decimal place)
     */
    public function get_course_progress(): float {
        $tracked = 0;
        $done = 0;
        foreach ($this->modinfo->cms as $cm) {
            if (!$this->is_cm_listable($cm)) {
                continue;
            }
            if ($cm->completion == COMPLETION_TRACKING_NONE) {
                continue;
            }
            $tracked++;
            $data = $this->completion->get_data($cm, false, $this->user->id);
            if ($this->is_completionstate_done((int)$data->completionstate)) {
                $done++;
            }
        }
        if ($tracked === 0) {
            return 0.0;
        }
        return round(($done / $tracked) * 100, 1);
    }

    /**
     * Number of visible top-level course sections AFTER the current one.
     *
     * Walks section numbers 1..last via the format's canonical API and skips
     * any delegated sections (e.g. children created by mod_subsection) so the
     * count matches the visible chapter list on /course/view.php.
     *
     * @return int
     */
    public function get_sections_remaining(): int {
        $current = (int)$this->get_current_section()->section;
        $lastnum = $this->get_last_section_number();
        $count = 0;
        for ($n = $current + 1; $n <= $lastnum; $n++) {
            $section = $this->modinfo->get_section_info($n);
            if (!$this->is_top_level_section($section)) {
                continue;
            }
            $count++;
        }
        return $count;
    }

    /**
     * Top-level sections strictly before the current one where every tracked
     * activity is complete. Delegated subsections are skipped.
     *
     * @return int
     */
    public function get_sections_completed(): int {
        $current = (int)$this->get_current_section()->section;
        $count = 0;
        for ($n = 1; $n < $current; $n++) {
            $section = $this->modinfo->get_section_info($n);
            if (!$this->is_top_level_section($section)) {
                continue;
            }
            if ($this->is_section_fully_complete($n)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Total visible top-level course sections (excludes section 0 and any
     * delegated subsections).
     *
     * @return int
     */
    public function get_total_sections(): int {
        $lastnum = $this->get_last_section_number();
        $count = 0;
        for ($n = 1; $n <= $lastnum; $n++) {
            $section = $this->modinfo->get_section_info($n);
            if (!$this->is_top_level_section($section)) {
                continue;
            }
            $count++;
        }
        return $count;
    }

    /**
     * Is this a real, top-level course section the learner can navigate to
     * from the course homepage? Returns false for null, hidden-to-user, and
     * delegated (subsection-owned) sections.
     *
     * @param section_info|null $section
     * @return bool
     */
    protected function is_top_level_section(?section_info $section): bool {
        if (!$section || !$section->uservisible) {
            return false;
        }
        if ($section->is_delegated()) {
            return false;
        }
        return true;
    }

    /**
     * Last numbered section in the course, via the format API.
     *
     * @return int
     */
    protected function get_last_section_number(): int {
        return (int)course_get_format($this->course)->get_last_section_number();
    }

    /**
     * Total visible top-level sections in the course that have every tracked
     * activity completed (any-where in the course, not bounded by current).
     *
     * @return int
     */
    public function get_course_completed_sections(): int {
        $count = 0;
        $lastnum = $this->get_last_section_number();
        for ($n = 1; $n <= $lastnum; $n++) {
            $section = $this->modinfo->get_section_info($n);
            if (!$this->is_top_level_section($section)) {
                continue;
            }
            if ($this->is_section_fully_complete($n)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Course-wide activity counts: total tracked activities (completion enabled)
     * and how many of those the user has completed. Excludes subsection wrappers
     * and the Section Flow itself.
     *
     * @return array{completed:int,total:int}
     */
    public function get_course_activity_counts(): array {
        $tracked = 0;
        $done = 0;
        foreach ($this->modinfo->cms as $cm) {
            if ((int)$cm->id === (int)$this->cm->id) {
                continue;
            }
            if ($cm->modname === 'endofsection' || $cm->modname === 'subsection') {
                continue;
            }
            if (!$this->is_cm_listable($cm)) {
                continue;
            }
            if ($cm->completion == COMPLETION_TRACKING_NONE) {
                continue;
            }
            $tracked++;
            $data = $this->completion->get_data($cm, false, $this->user->id);
            if ($this->is_completionstate_done((int)$data->completionstate)) {
                $done++;
            }
        }
        return ['completed' => $done, 'total' => $tracked];
    }

    /**
     * Course-wide quiz counts: total quizzes the user can see, and how many
     * the user has completed (using the quiz's own completion criteria, e.g.
     * pass-grade or view).
     *
     * @return array{completed:int,total:int}
     */
    public function get_course_quiz_counts(): array {
        $total = 0;
        $done = 0;
        foreach ($this->modinfo->cms as $cm) {
            if ($cm->modname !== 'quiz') {
                continue;
            }
            if (!$this->is_cm_listable($cm)) {
                continue;
            }
            $total++;
            if ($cm->completion == COMPLETION_TRACKING_NONE) {
                // No completion criteria configured for this quiz — can't be "done".
                continue;
            }
            $data = $this->completion->get_data($cm, false, $this->user->id);
            if ($this->is_completionstate_done((int)$data->completionstate)) {
                $done++;
            }
        }
        return ['completed' => $done, 'total' => $total];
    }

    /**
     * Resolve the URL the "Continue" button should navigate to.
     *
     * @return moodle_url|null null when there is no next section
     */
    public function get_next_activity_url(): ?moodle_url {
        $next = $this->get_next_section();
        if (!$next) {
            return null;
        }

        $sectionnum = (int)$next->section;
        if (!empty($this->modinfo->sections[$sectionnum])) {
            foreach ($this->modinfo->sections[$sectionnum] as $cmid) {
                $cm = $this->modinfo->cms[$cmid];
                if (!$cm->uservisible || !$cm->is_visible_on_course_page()) {
                    continue;
                }
                if ($cm->modname === 'label') {
                    continue;
                }
                return new moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $cm->id]);
            }
        }

        return new moodle_url('/course/section.php', ['id' => $next->id]);
    }

    /**
     * Display title of the next section.
     *
     * @return string|null
     */
    public function get_next_section_title(): ?string {
        $next = $this->get_next_section();
        if (!$next) {
            return null;
        }
        return get_section_name($this->course, $next);
    }

    /**
     * True if every tracked activity in the current section is complete.
     *
     * @return bool
     */
    public function is_section_complete(): bool {
        $sectionnum = (int)$this->get_current_section()->section;
        return $this->is_section_fully_complete($sectionnum);
    }

    /**
     * Activities in the current section that have completion tracking enabled
     * but the user has NOT yet completed. Used to gate the Continue button.
     *
     * @return cm_info[]
     */
    public function get_incomplete_required_activities(): array {
        $result = [];
        foreach ($this->collect_section_cms_recursive($this->get_current_section()) as $cm) {
            if ($cm->completion == COMPLETION_TRACKING_NONE) {
                continue;
            }
            $data = $this->completion->get_data($cm, false, $this->user->id);
            if ($this->is_completionstate_done((int)$data->completionstate)) {
                continue;
            }
            $result[$cm->id] = $cm;
        }
        return $result;
    }

    /**
     * Build the full template context for the celebration page.
     *
     * @return array
     */
    public function get_page_data(): array {
        global $CFG;

        $section = $this->get_current_section();
        $sectionnum = (int)$section->section;
        $sectionname = get_section_name($this->course, $section);

        $sectionactivities = $this->get_section_activities();
        $completedactivities = $this->get_completed_activities();
        $courseprogress = $this->get_course_progress();
        $sectionsremaining = $this->get_sections_remaining();
        $sectionscompleted = $this->get_sections_completed();
        $totalsections = $this->get_total_sections();

        $nexturl = $this->get_next_activity_url();
        $nextsectiontitle = $this->get_next_section_title();
        $hasnextsection = $nexturl !== null;

        $totaltracked = 0;
        foreach ($sectionactivities as $cm) {
            if ($cm->completion != COMPLETION_TRACKING_NONE) {
                $totaltracked++;
            }
        }
        $sectionprogress = $totaltracked > 0
            ? (int)round((count($completedactivities) / $totaltracked) * 100)
            : 0;

        $iscoursefinished = !$hasnextsection;
        $sectioncomplete = $this->is_section_complete();

        // Pick the right title/message pair based on the section's completion state.
        if ($sectioncomplete) {
            $title = !empty($this->instance->customtitle)
                ? $this->instance->customtitle
                : get_string('defaultcustomtitle', 'mod_endofsection');
            $messagetemplate = !empty($this->instance->custommessage)
                ? $this->instance->custommessage
                : get_string('defaultcustommessage', 'mod_endofsection');
            $messageformat = (int)($this->instance->custommessageformat ?? FORMAT_HTML);
        } else {
            $title = !empty($this->instance->incompletetitle)
                ? $this->instance->incompletetitle
                : get_string('defaultincompletetitle', 'mod_endofsection');
            $messagetemplate = !empty($this->instance->incompletemessage)
                ? $this->instance->incompletemessage
                : get_string('defaultincompletemessage', 'mod_endofsection');
            $messageformat = (int)($this->instance->incompletemessageformat ?? FORMAT_HTML);
        }

        // Pluralise the "sections to go" phrase so the message reads naturally
        // for any count: "1 section", "5 sections".
        $sectionsremaining_phrase = $sectionsremaining === 1
            ? get_string('sectionsremaining_singular', 'mod_endofsection', $sectionsremaining)
            : get_string('sectionsremaining_plural', 'mod_endofsection', $sectionsremaining);

        $placeholders = [
            'firstname' => $this->user->firstname ?? '',
            'coursename' => format_string($this->course->fullname),
            'sectionname' => $sectionname,
            'sectionnumber' => $sectionnum,
            'sectionscompleted' => $sectionscompleted,
            'sectionsremaining' => $sectionsremaining,
            'sectionsremaining_phrase' => $sectionsremaining_phrase,
            'totalsections' => $totalsections,
            'courseprogress' => $courseprogress,
            'sectionprogress' => $sectionprogress,
            'completedactivities' => count($completedactivities),
            'totalactivities' => $totaltracked,
        ];

        $message = $this->apply_placeholders($messagetemplate, $placeholders);
        $cmcontext = \context_module::instance($this->cm->id);
        $message = format_text(
            $message,
            $messageformat,
            ['context' => $cmcontext, 'noclean' => true]
        );

        // Build the grouped activity list for "What you completed". Each
        // group renders independently in the template — direct activities
        // come without a header; subsection groups are labelled.
        $scope = !empty($this->instance->activityscope)
            ? (string)$this->instance->activityscope
            : 'current_section';

        if ($scope === 'course') {
            // Course-wide mode: a single flat group, no header.
            $rawgroups = [[
                'name' => '',
                'issubsection' => false,
                'items' => $this->get_course_activities_flat(),
            ]];
        } else {
            $rawgroups = $this->collect_section_groups($this->get_current_section());
        }

        $groups = [];
        $totalitems = 0;
        foreach ($rawgroups as $group) {
            $groupitems = [];
            foreach ($group['items'] as $cm) {
                $istracked = $cm->completion != COMPLETION_TRACKING_NONE;
                $isdone = isset($completedactivities[$cm->id]);
                $islocked = !$cm->uservisible && $cm->is_visible_on_course_page();
                if ($islocked) {
                    $status = get_string('lockedstatus', 'mod_endofsection');
                } else if (!$istracked) {
                    $status = get_string('statusoptional', 'mod_endofsection');
                } else if ($isdone) {
                    $status = get_string('completedstatus', 'mod_endofsection');
                } else {
                    $status = get_string('notcompletedstatus', 'mod_endofsection');
                }
                $groupitems[] = [
                    'name' => format_string($cm->name),
                    'type' => get_string('pluginname', 'mod_' . $cm->modname),
                    'completed' => $isdone,
                    'locked' => $islocked,
                    'optional' => !$istracked,
                    'status' => $status,
                ];
            }
            if (empty($groupitems)) {
                continue;
            }
            $groups[] = [
                'name' => $group['name'],
                'issubsection' => $group['issubsection'],
                'items' => $groupitems,
            ];
            $totalitems += count($groupitems);
        }

        $continueurl = $hasnextsection
            ? new moodle_url('/mod/endofsection/continue.php', [
                'id' => $this->cm->id,
                'sesskey' => sesskey(),
            ])
            : new moodle_url('/course/view.php', ['id' => $this->course->id]);

        $buttontext = !empty($this->instance->buttontext)
            ? $this->instance->buttontext
            : get_string('defaultbuttontext', 'mod_endofsection');
        if (!$hasnextsection) {
            $buttontext = get_string('finishcourse', 'mod_endofsection');
        }

        // The side-panel headline and "Up next" card mirror the section's
        // completion state: locked while required activities remain, unlocked
        // once the section is fully done.
        $nextsectionlocked = $hasnextsection && !$sectioncomplete;
        if ($nextsectionlocked) {
            $sidepaneltitle = ($nextsectiontitle ? format_string($nextsectiontitle) . ' ' : '')
                . get_string('lockedsuffix', 'mod_endofsection');
            $nextcardlabel = get_string('nextcardlocked', 'mod_endofsection');
            $nextcarddesc = get_string('nextcarddesclocked', 'mod_endofsection');
        } else {
            $sidepaneltitle = ($nextsectiontitle ? format_string($nextsectiontitle) . ' ' : '')
                . get_string('unlockedsuffix', 'mod_endofsection');
            $nextcardlabel = get_string('upnext', 'mod_endofsection');
            $nextcarddesc = get_string('nextsectiondescription', 'mod_endofsection');
        }

        $badgestyle = $this->get_badge_style($sectioncomplete);

        return [
            // Identity / personalisation.
            'firstname' => $this->user->firstname ?? '',
            'coursename' => format_string($this->course->fullname),
            'sectiontitle' => $sectionname,
            'sectionnumber' => $sectionnum,

            // Stats.
            'sectionscompleted' => $sectionscompleted,
            'totalsections' => $totalsections,
            'sectionsremaining' => $sectionsremaining,
            'courseprogress' => $courseprogress,
            'sectionprogress' => $sectionprogress,
            'completedactivities' => count($completedactivities),
            'totalactivities' => $totaltracked,

            // Continue-button lock state.
            'lockcontinue' => (bool)($this->instance->lockcontinue ?? 1),
            'incompleterequired' => array_values(array_map(
                static fn($cm) => ['id' => (int)$cm->id, 'name' => format_string($cm->name)],
                $this->get_incomplete_required_activities()
            )),

            // Display flags.
            'showprogress' => (bool)$this->instance->showprogress,
            'shownextsectioninfo' => (bool)($this->instance->shownextsectioninfo ?? 1),
            'showcompleteditems' => (bool)$this->instance->showcompleteditems && $totalitems > 0,
            'sectioncomplete' => $sectioncomplete,
            'badgestyle' => $badgestyle,

            // Copy.
            'title' => format_string($title),
            'message' => $message,
            'buttontext' => format_string($buttontext),

            // Navigation.
            'continueurl' => $continueurl->out(false),
            'courseurl' => (new moodle_url('/course/view.php', ['id' => $this->course->id]))->out(false),
            'nextsectiontitle' => $nextsectiontitle ? format_string($nextsectiontitle) : '',
            'hasnextsection' => $hasnextsection,
            'iscoursefinished' => $iscoursefinished,

            // Side-panel lock state.
            'nextsectionlocked' => $nextsectionlocked,
            'sidepaneltitle' => $sidepaneltitle,
            'nextcardlabel' => $nextcardlabel,
            'nextcarddesc' => $nextcarddesc,

            // Activity list, grouped by subsection.
            'groups' => $groups,
            'hasitems' => $totalitems > 0,
        ];
    }

    /**
     * Upsert the per-user attempt row to record this view.
     *
     * @param array $pagedata the same array returned by get_page_data()
     */
    public function record_view(array $pagedata): void {
        global $DB;

        $now = time();
        $existing = $DB->get_record('endofsection_attempts', [
            'sectionflowid' => $this->instance->id,
            'userid' => $this->user->id,
        ]);

        $sectioncomplete = !empty($pagedata['sectioncomplete']);
        $row = (object)[
            'sectionflowid' => $this->instance->id,
            'courseid' => $this->course->id,
            'userid' => $this->user->id,
            'sectionnum' => (int)$this->get_current_section()->section,
            'viewed' => 1,
            'sectioncompleted' => $sectioncomplete ? 1 : 0,
            'progresspercent' => (float)$pagedata['courseprogress'],
            'completedactivities' => (int)$pagedata['completedactivities'],
            'totalactivities' => (int)$pagedata['totalactivities'],
            'lastviewed' => $now,
            'timemodified' => $now,
        ];

        if ($existing) {
            $row->id = $existing->id;
            $row->buttonclicked = $existing->buttonclicked;
            $row->firstviewed = $existing->firstviewed ?? $now;
            // Stamp timecompleted the first time it transitions to complete.
            $row->timecompleted = ($sectioncomplete && empty($existing->timecompleted))
                ? $now
                : $existing->timecompleted;
            $DB->update_record('endofsection_attempts', $row);
        } else {
            $row->buttonclicked = 0;
            $row->firstviewed = $now;
            $row->timecompleted = $sectioncomplete ? $now : null;
            $DB->insert_record('endofsection_attempts', $row);
        }
    }

    /**
     * Mark the continue button as clicked for this user.
     */
    public function record_continue_click(): void {
        global $DB;

        $now = time();
        $existing = $DB->get_record('endofsection_attempts', [
            'sectionflowid' => $this->instance->id,
            'userid' => $this->user->id,
        ]);

        if ($existing) {
            $existing->buttonclicked = 1;
            $existing->lastviewed = $now;
            $existing->timemodified = $now;
            $DB->update_record('endofsection_attempts', $existing);
        } else {
            $DB->insert_record('endofsection_attempts', (object)[
                'sectionflowid' => $this->instance->id,
                'courseid' => $this->course->id,
                'userid' => $this->user->id,
                'sectionnum' => (int)$this->get_current_section()->section,
                'viewed' => 1,
                'buttonclicked' => 1,
                'sectioncompleted' => $this->is_section_complete() ? 1 : 0,
                'progresspercent' => $this->get_course_progress(),
                'completedactivities' => count($this->get_completed_activities()),
                'totalactivities' => count($this->get_section_activities()),
                'firstviewed' => $now,
                'lastviewed' => $now,
                'timemodified' => $now,
            ]);
        }
    }

    /**
     * Find the next visible top-level section after the current one.
     *
     * @return section_info|null
     */
    protected function get_next_section(): ?section_info {
        $current = (int)$this->get_current_section()->section;
        $lastnum = $this->get_last_section_number();
        for ($n = $current + 1; $n <= $lastnum; $n++) {
            $section = $this->modinfo->get_section_info($n);
            if (!$this->is_top_level_section($section)) {
                continue;
            }
            return $section;
        }
        return null;
    }

    /**
     * True if every tracked direct activity in the given section number is
     * complete. Subsection wrappers and the Section Flow itself are skipped.
     *
     * @param int $sectionnum
     * @param int|null $changedcmid If specified, the completed activity must be counted in the section
     * @return bool
     */
    public function is_section_fully_complete(int $sectionnum, ?int $changedcmid = null): bool {
        $section = $this->modinfo->get_section_info($sectionnum);
        if (!$section) {
            return false;
        }
        $hastracked = false;
        $activities = $this->collect_section_cms_recursive($section);
        if ($changedcmid !== null && empty($activities[$changedcmid]->completion)) {
            return false;
        }
        foreach ($activities as $cm) {
            if ($cm->completion == COMPLETION_TRACKING_NONE) {
                continue;
            }
            $hastracked = true;
            $data = $this->completion->get_data($cm, false, $this->user->id);
            if (!$this->is_completionstate_done((int)$data->completionstate)) {
                return false;
            }
        }
        return $hastracked;
    }

    /**
     * @param int $state
     * @return bool true if the state counts as "done"
     */
    protected function is_completionstate_done(int $state): bool {
        return $state === COMPLETION_COMPLETE || $state === COMPLETION_COMPLETE_PASS;
    }

    /**
     * Replace {token} placeholders in a template string.
     *
     * @param string $template
     * @param array $values keyed by token name (without braces)
     * @return string
     */
    protected function apply_placeholders(string $template, array $values): string {
        $search = [];
        $replace = [];
        foreach ($values as $key => $value) {
            $search[] = '{' . $key . '}';
            $replace[] = (string)$value;
        }
        return str_replace($search, $replace, $template);
    }
}
