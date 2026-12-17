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
 * Language strings for the Section Flow activity module.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Plugin identity.
$string['pluginname'] = 'End of Section';
$string['modulename'] = 'End of Section';
$string['modulenameplural'] = 'End of Section activities';
$string['modulename_help'] = 'The End of Section activity acts as an end-of-section checkpoint. When learners reach it, they see a celebratory completion screen with their progress, the activities they finished in the section, and a button to continue to the next section.';
$string['pluginadministration'] = 'End of Section administration';

// Admin settings.
$string['badgecolours'] = 'Hero badge colours';
$string['badgecolours_desc'] = 'Configure the icon badge colours shown on the End of Section screen.';
$string['successbadgebackground'] = 'Success badge background';
$string['successbadgebackground_desc'] = 'Background colour for the badge when all required activities in the section are complete.';
$string['successbadgetext'] = 'Success badge icon colour';
$string['successbadgetext_desc'] = 'Icon/text colour for the badge when all required activities in the section are complete.';
$string['progressbadgebackground'] = 'Progress badge background';
$string['progressbadgebackground_desc'] = 'Background colour for the badge while the section still has required activities to complete.';
$string['progressbadgetext'] = 'Progress badge icon colour';
$string['progressbadgetext_desc'] = 'Icon/text colour for the badge while the section still has required activities to complete.';

// Section header.
$string['sectioncomplete'] = 'Section Complete';
$string['nextstep'] = 'Next Step';

// Capability strings.
$string['endofsection:addinstance'] = 'Add a new Section Flow activity';
$string['endofsection:view'] = 'View Section Flow activity';

// Form fields.
$string['contentheader_complete'] = 'When the section is complete';
$string['contentheader_incomplete'] = 'When the section is still in progress';
$string['customtitle'] = 'Title (section complete)';
$string['customtitle_help'] = 'Heading shown when every tracked activity in the section has been completed. Leave blank to use the default ("Congratulations!").';
$string['custommessage'] = 'Message (section complete)';
$string['custommessage_help'] = 'Body text shown alongside the title when the section is fully complete. You can use these placeholders: {firstname}, {coursename}, {sectionname}, {sectionnumber}, {sectionscompleted}, {sectionsremaining}, {sectionsremaining_phrase} (auto-pluralised, e.g. "1 section" or "5 sections"), {totalsections}, {courseprogress}, {completedactivities}, {totalactivities}.';
$string['incompletetitle'] = 'Title (section in progress)';
$string['incompletetitle_help'] = 'Heading shown while the section still has activities to finish. Only used when "Hide when section is incomplete" is off.';
$string['incompletemessage'] = 'Message (section in progress)';
$string['incompletemessage_help'] = 'Body text shown while the section is still in progress. The same placeholders work here as in the complete-state message (including {sectionsremaining_phrase}).';
$string['buttontext'] = 'Continue button text';
$string['buttontext_help'] = 'Label for the call-to-action button that takes the learner to the next section. Leave blank to use the default.';
$string['displaysettings'] = 'Display options';
$string['showprogress'] = 'Show section progress';
$string['showprogress_help'] = 'Display a progress bar based on activities in this section that have completion tracking enabled.';
$string['shownextsectioninfo'] = 'Show next section information';
$string['shownextsectioninfo_help'] = 'Show the side panel with next section details or a course completion summary.';
$string['showcompleteditems'] = 'Show activity status list';
$string['showcompleteditems_help'] = 'Display a checklist of activities in this section with each learner\'s current completion status.';
$string['showconfetti'] = 'Show celebration animation';
$string['showconfetti_help'] = 'Play confetti once for newly completed chapters or sections in this part of the course. After Moodle records course completion, play it each time the learner opens the course homepage. Respects the learner\'s reduced-motion preference.';
$string['privacy:metadata:celebrations'] = 'Records which course, section and chapter completion celebrations are pending or have been shown.';
$string['autodetectnext'] = 'Auto-detect next activity';
$string['autodetectnext_help'] = 'Find the first visible activity in the next section automatically. Disable to send learners back to the course home instead.';
$string['lockcontinue'] = 'Block continue until required activities are complete';
$string['lockcontinue_help'] = 'When enabled, the Continue button is locked until every activity in this section that has completion tracking enabled is finished. Clicking it pops up a list of what\'s still pending. Disable to let learners advance at any time.';
$string['lockedtitle'] = 'A few activities still need your attention';
$string['lockedmessage'] = 'You haven\'t finished every required activity in this section yet. Please complete the following before moving on:';
$string['hidewhenincomplete'] = 'Hide when section is incomplete';
$string['hidewhenincomplete_help'] = 'When enabled, this activity is hidden from learners until every tracked activity in the section has been completed. Disable to always show it — in that case, the in-progress title and message are used until the section is complete.';
$string['activityscope'] = 'Activities to list';
$string['activityscope_help'] = 'Choose which activities appear under "What you completed". "Current section" lists only the activities directly in this section (default). "Whole course" lists every visible activity across all sections of the course.';
$string['activityscope_currentsection'] = 'Current section';
$string['activityscope_course'] = 'Whole course';

// Defaults.
$string['defaultname'] = 'End of Section {$a}';
$string['defaultcustomtitle'] = 'Congratulations!';
$string['defaultcustommessage'] = '{sectionname} is complete! Only {sectionsremaining_phrase} to go before you finish {coursename}.';
$string['sectionsremaining_singular'] = '{$a} section';
$string['sectionsremaining_plural'] = '{$a} sections';
$string['defaultincompletetitle'] = 'Almost there';
$string['defaultincompletemessage'] = 'Complete the remaining activities in {sectionname} to unlock the next step.';
$string['defaultbuttontext'] = 'Continue to Next Section';

// View page copy.
$string['statsections'] = 'Section Progress';
$string['statactivities'] = 'Activities Progress';
$string['statquiz'] = 'Quiz Progress';
$string['sectionprogress'] = 'Section progress';
$string['requiredactivitiescomplete'] = 'required activities completed';
$string['whatyoucompleted'] = 'Activity checklist';
$string['alldone'] = 'All done';
$string['completedstatus'] = 'Completed successfully';
$string['notcompletedstatus'] = 'Not completed yet';
$string['lockedstatus'] = 'Locked until requirements are met';
$string['statusoptional'] = 'Optional';
$string['unlockedsuffix'] = 'is unlocked';
$string['lockedsuffix'] = 'is locked';
$string['nextcardlocked'] = 'Locked';
$string['nextcarddesclocked'] = 'Complete this section to unlock the next one.';
$string['upnext'] = 'Up next';
$string['nextsectiondescription'] = 'Start with the first activity in the next section.';
$string['tip'] = 'Tip';
$string['progresssaved'] = 'Your progress is saved automatically.';
$string['backtocoursehome'] = 'Back to Course Home';
$string['finishcourse'] = 'Finish Course';
$string['coursecomplete'] = 'Course Complete';
$string['coursecompletedescription'] = 'You\'ve reached the end of this course. Well done!';

// Index page.
$string['nosectionflows'] = 'No Section Flow activities have been added to this course yet.';

// Events.
$string['eventcoursemoduleviewed'] = 'Section Flow viewed';
$string['eventcontinueclicked'] = 'Section Flow continue clicked';

// Privacy.
$string['privacy:metadata:endofsection_attempts'] = 'Records each user\'s view of, and interaction with, a Section Flow activity.';
$string['privacy:metadata:endofsection_attempts:userid'] = 'The user who viewed the Section Flow activity.';
$string['privacy:metadata:endofsection_attempts:sectionflowid'] = 'The Section Flow instance that was viewed.';
$string['privacy:metadata:endofsection_attempts:viewed'] = 'Whether the user has viewed the celebration screen.';
$string['privacy:metadata:endofsection_attempts:buttonclicked'] = 'Whether the user clicked the continue button.';
$string['privacy:metadata:endofsection_attempts:progresspercent'] = 'Course completion percentage at the time of viewing.';
$string['privacy:metadata:endofsection_attempts:firstviewed'] = 'The first time the user viewed this activity.';
$string['privacy:metadata:endofsection_attempts:lastviewed'] = 'The most recent time the user viewed this activity.';
