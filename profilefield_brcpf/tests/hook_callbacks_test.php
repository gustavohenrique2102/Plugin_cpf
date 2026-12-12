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
 * Tests for the link to the conversion page on the "User profile fields" page.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * Runs the callback on a page with the given URL.
     *
     * @param string $url
     * @return string HTML added by the callback.
     */
    private function run_on(string $url): string {
        global $PAGE;
        $PAGE->set_url($url);
        $PAGE->set_context(\context_system::instance());
        $hook = new after_standard_main_region_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::after_standard_main_region_html_generation($hook);
        return $hook->get_output();
    }

    public function test_admin_sees_link_on_profile_fields_page(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->assertStringContainsString('/user/profile/field/brcpf/convert.php', $this->run_on('/user/profile/index.php'));
    }

    public function test_link_is_not_shown_on_other_pages(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->assertSame('', $this->run_on('/user/profile/index.php?action=editfield&id=1'));
        $this->assertSame('', $this->run_on('/my/'));
    }

    public function test_link_is_not_shown_to_other_users(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertSame('', $this->run_on('/user/profile/index.php'));
    }
}
