# mod_endofsection

Section Flow — a Moodle activity module that marks the end of a section and controls progression to the next one.

- **Component:** `mod_endofsection`
- **Maturity:** Alpha
- **Release:** 0.4.3 (Moodle build `2026112902`)
- **Requires:** Moodle 4.5 (2024100700) or later
- **License:** GNU GPL v3 or later

## Installation

With **Show celebration animation** enabled, Section Flow celebrates a newly completed section or chapter once. It also celebrates when Moodle records course completion. Reloading the course page does not replay a celebration.

The **Show next section information** option controls the side panel. It is enabled by default. Turn it off to give the main card the full width.

Copy this directory to your Moodle install at `mod/endofsection/`, then visit **Site administration → Notifications** to complete the database upgrade.
