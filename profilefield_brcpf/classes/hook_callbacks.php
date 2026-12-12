<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace profilefield_brcpf;

use core\hook\output\after_standard_main_region_html_generation;

/**
 * Hook callbacks for profilefield_brcpf.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Adds a link to the field conversion page on the "User profile fields" page.
     *
     * Moodle does not let the type of an existing field be changed, so the link
     * is the way into the conversion without changing Moodle code.
     *
     * @param after_standard_main_region_html_generation $hook
     */
    public static function after_standard_main_region_html_generation(after_standard_main_region_html_generation $hook): void {
        global $PAGE;
        if (during_initial_install() || !isloggedin() || !$PAGE->has_set_url()) {
            return;
        }
        $profilefields = new \moodle_url('/user/profile/index.php');
        if (!$PAGE->url->compare($profilefields, URL_MATCH_EXACT)) {
            return;
        }
        if (!has_capability('moodle/site:config', \context_system::instance())) {
            return;
        }
        $link = \html_writer::link(
            new \moodle_url('/user/profile/field/brcpf/convert.php'),
            get_string('convert_link', 'profilefield_brcpf')
        );
        $hook->add_html($hook->renderer->notification(
            get_string('convert_notice', 'profilefield_brcpf') . ' ' . $link,
            \core\output\notification::NOTIFY_INFO,
            false
        ));
    }
}
