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
 * Upgrade steps for End of Section.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Run upgrade steps for the plugin.
 *
 * @param int $oldversion the version we are upgrading from
 * @return bool always true
 */
function xmldb_endofsection_upgrade(int $oldversion): bool {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026042906) {
        $table = new xmldb_table('endofsection');

        // 1. Add the new in-progress text fields.
        $incompletetitle = new xmldb_field(
            'incompletetitle', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'custommessageformat');
        if (!$dbman->field_exists($table, $incompletetitle)) {
            $dbman->add_field($table, $incompletetitle);
        }

        $incompletemessage = new xmldb_field(
            'incompletemessage', XMLDB_TYPE_TEXT, null, null, null, null, null, 'incompletetitle');
        if (!$dbman->field_exists($table, $incompletemessage)) {
            $dbman->add_field($table, $incompletemessage);
        }

        $incompletemessageformat = new xmldb_field(
            'incompletemessageformat', XMLDB_TYPE_INTEGER, '4', null, null, null, '1', 'incompletemessage');
        if (!$dbman->field_exists($table, $incompletemessageformat)) {
            $dbman->add_field($table, $incompletemessageformat);
        }

        // 2. Rename "requiresectioncomplete" to "hidewhenincomplete" (and flip default 1 -> 0).
        $oldfield = new xmldb_field(
            'requiresectioncomplete', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $newfield = new xmldb_field(
            'hidewhenincomplete', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        if ($dbman->field_exists($table, $oldfield) && !$dbman->field_exists($table, $newfield)) {
            $dbman->rename_field($table, $oldfield, 'hidewhenincomplete');
            $dbman->change_field_default($table, $newfield);
        }

        upgrade_mod_savepoint(true, 2026042906, 'endofsection');
    }

    if ($oldversion < 2026042911) {
        $table = new xmldb_table('endofsection');
        $field = new xmldb_field(
            'activityscope', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'current_section', 'hidewhenincomplete');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026042911, 'endofsection');
    }

    if ($oldversion < 2026042915) {
        $table = new xmldb_table('endofsection');
        $field = new xmldb_field(
            'lockcontinue', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'activityscope');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026042915, 'endofsection');
    }

    if ($oldversion < 2026112902) {
        $table = new xmldb_table('endofsection');
        $field = new xmldb_field(
            'shownextsectioninfo',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '1',
            'showprogress'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026112902, 'endofsection');
    }

    return true;
}
