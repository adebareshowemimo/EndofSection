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
 * Plugin administration settings.
 *
 * @package    mod_endofsection
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('mod_endofsection_settings', new lang_string('pluginname', 'mod_endofsection'));

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading(
            'mod_endofsection/badgecolours',
            get_string('badgecolours', 'mod_endofsection'),
            get_string('badgecolours_desc', 'mod_endofsection')
        ));

        $settings->add(new admin_setting_configcolourpicker(
            'mod_endofsection/successbadgebackground',
            get_string('successbadgebackground', 'mod_endofsection'),
            get_string('successbadgebackground_desc', 'mod_endofsection'),
            '#22c55e'
        ));

        $settings->add(new admin_setting_configcolourpicker(
            'mod_endofsection/successbadgetext',
            get_string('successbadgetext', 'mod_endofsection'),
            get_string('successbadgetext_desc', 'mod_endofsection'),
            '#ffffff'
        ));

        $settings->add(new admin_setting_configcolourpicker(
            'mod_endofsection/progressbadgebackground',
            get_string('progressbadgebackground', 'mod_endofsection'),
            get_string('progressbadgebackground_desc', 'mod_endofsection'),
            '#f59e0b'
        ));

        $settings->add(new admin_setting_configcolourpicker(
            'mod_endofsection/progressbadgetext',
            get_string('progressbadgetext', 'mod_endofsection'),
            get_string('progressbadgetext_desc', 'mod_endofsection'),
            '#ffffff'
        ));
    }
}
