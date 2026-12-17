# mod_endofsection

Section Flow — a Moodle activity module that marks the end of a section and controls progression to the next one.

- **Component:** `mod_endofsection`
- **Maturity:** Alpha
- **Release:** 0.4.4 (Moodle build `2026121600`)
- **Requires:** Moodle 4.5 (2024100700) or later
- **License:** GNU GPL v3 or later

## Installation

With **Show celebration animation** enabled, Section Flow celebrates a newly completed section or chapter once. After Moodle records course completion, learners see confetti each time they open the course homepage, including on reload. The animation respects the learner's reduced-motion preference.

The **Show next section information** option controls the side panel. It is enabled by default. Turn it off to give the main card the full width.

Copy this directory to your Moodle install at `mod/endofsection/`, then visit **Site administration → Notifications** to complete the database upgrade.
