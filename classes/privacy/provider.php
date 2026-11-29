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
 * Privacy Subsystem implementation for mod_endofsection.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_endofsection\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_endofsection\local\celebrations;

defined('MOODLE_INTERNAL') || die();

/**
 * GDPR provider for the Section Flow attempts table.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider,
    \core_privacy\local\request\core_userlist_provider {

    /**
     * Describe the data the plugin stores.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(celebrations::PREFERENCE, 'privacy:metadata:celebrations');
        $collection->add_database_table('endofsection_attempts', [
            'userid' => 'privacy:metadata:endofsection_attempts:userid',
            'sectionflowid' => 'privacy:metadata:endofsection_attempts:sectionflowid',
            'viewed' => 'privacy:metadata:endofsection_attempts:viewed',
            'buttonclicked' => 'privacy:metadata:endofsection_attempts:buttonclicked',
            'progresspercent' => 'privacy:metadata:endofsection_attempts:progresspercent',
            'firstviewed' => 'privacy:metadata:endofsection_attempts:firstviewed',
            'lastviewed' => 'privacy:metadata:endofsection_attempts:lastviewed',
        ], 'privacy:metadata:endofsection_attempts');
        return $collection;
    }

    /**
     * Export the learner's recorded Section Flow celebrations.
     *
     * @param int $userid Learner ID
     */
    public static function export_user_preferences(int $userid): void {
        $value = get_user_preferences(celebrations::PREFERENCE, null, $userid);
        if ($value !== null) {
            writer::export_user_preference(
                'mod_endofsection',
                celebrations::PREFERENCE,
                $value,
                get_string('privacy:metadata:celebrations', 'mod_endofsection')
            );
        }
    }

    /**
     * Find module contexts where the user has attempt rows.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $sql = "SELECT DISTINCT ctx.id
                  FROM {endofsection_attempts} a
                  JOIN {endofsection} s ON s.id = a.sectionflowid
                  JOIN {course_modules} cm ON cm.instance = s.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :modlevel
                 WHERE a.userid = :userid";

        $contextlist->add_from_sql($sql, [
            'modname' => 'endofsection',
            'modlevel' => CONTEXT_MODULE,
            'userid' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Find users with data in a given context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_MODULE) {
            return;
        }

        $sql = "SELECT a.userid
                  FROM {endofsection_attempts} a
                  JOIN {endofsection} s ON s.id = a.sectionflowid
                  JOIN {course_modules} cm ON cm.instance = s.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                 WHERE cm.id = :cmid";

        $userlist->add_from_sql('userid', $sql, [
            'modname' => 'endofsection',
            'cmid' => $context->instanceid,
        ]);
    }

    /**
     * Export the user's data for the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();
        $userid = $user->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_MODULE) {
                continue;
            }
            $cm = get_coursemodule_from_id('endofsection', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $attempt = $DB->get_record('endofsection_attempts', [
                'sectionflowid' => $cm->instance,
                'userid' => $userid,
            ]);
            if (!$attempt) {
                continue;
            }

            $exportdata = (object)[
                'sectionnum' => $attempt->sectionnum,
                'viewed' => transform::yesno($attempt->viewed),
                'buttonclicked' => transform::yesno($attempt->buttonclicked),
                'sectioncompleted' => transform::yesno($attempt->sectioncompleted),
                'progresspercent' => $attempt->progresspercent,
                'completedactivities' => $attempt->completedactivities,
                'totalactivities' => $attempt->totalactivities,
                'firstviewed' => $attempt->firstviewed ? transform::datetime($attempt->firstviewed) : null,
                'lastviewed' => $attempt->lastviewed ? transform::datetime($attempt->lastviewed) : null,
                'timecompleted' => $attempt->timecompleted ? transform::datetime($attempt->timecompleted) : null,
            ];

            // Standard activity data + our attempt row, written under the activity context.
            helper::export_context_files($context, $user);
            writer::with_context($context)->export_data([], $exportdata);
        }
    }

    /**
     * Delete all user data in the given context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel !== CONTEXT_MODULE) {
            return;
        }
        $cm = get_coursemodule_from_id('endofsection', $context->instanceid);
        if (!$cm) {
            return;
        }
        $DB->delete_records('endofsection_attempts', ['sectionflowid' => $cm->instance]);
    }

    /**
     * Delete data for the user in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        if (empty($contextlist->count())) {
            return;
        }
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_MODULE) {
                continue;
            }
            $cm = get_coursemodule_from_id('endofsection', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $DB->delete_records('endofsection_attempts', [
                'sectionflowid' => $cm->instance,
                'userid' => $userid,
            ]);
        }
    }

    /**
     * Delete data for multiple users in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_MODULE) {
            return;
        }
        $cm = get_coursemodule_from_id('endofsection', $context->instanceid);
        if (!$cm) {
            return;
        }
        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }
        list($insql, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['sectionflowid'] = $cm->instance;
        $DB->delete_records_select(
            'endofsection_attempts',
            "sectionflowid = :sectionflowid AND userid {$insql}",
            $params
        );
    }
}
