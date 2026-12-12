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

/**
 * Tests for the field-settings form: choose between converting an existing field and creating a new one.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\profile_define_brcpf::class)]
final class define_test extends \advanced_testcase {
    protected function setUp(): void {
        global $CFG, $PAGE;
        parent::setUp();
        require_once($CFG->libdir . '/formslib.php');
        require_once($CFG->dirroot . '/user/profile/definelib.php');
        require_once($CFG->dirroot . '/user/profile/field/brcpf/define.class.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/user/profile/index.php');
    }

    /**
     * Builds the field-settings form as Moodle does and returns its HTML.
     *
     * @param int $id Field id (0 when creating a field).
     * @return string
     */
    private function form_html(int $id): string {
        $mform = new \MoodleQuickForm('profilefield', 'post', '');
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $define = new \profile_define_brcpf();
        $define->define_form($mform);
        $mform->setDefaults(['id' => $id]);
        $define->define_after_data($mform);
        return $mform->toHtml();
    }

    public function test_new_field_starts_with_convert_or_create_buttons(): void {
        global $PAGE;

        $html = $this->form_html(0);

        $this->assertStringContainsString(get_string('newfield_question', 'profilefield_brcpf'), $html);
        $this->assertStringContainsString('/user/profile/field/brcpf/convert.php', $html);
        $this->assertStringContainsString(get_string('newfield_convertbutton', 'profilefield_brcpf'), $html);
        $this->assertStringContainsString('data-action="profilefield_brcpf-create"', $html);
        $this->assertStringContainsString('profilefield_brcpf/new_field_choice', $PAGE->requires->get_end_code());
    }

    public function test_editing_existing_field_has_no_choice(): void {
        global $PAGE;
        $field = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'brcpf', 'shortname' => 'cpf', 'name' => 'CPF',
        ]);

        $html = $this->form_html((int) $field->id);

        $this->assertStringNotContainsString(get_string('newfield_question', 'profilefield_brcpf'), $html);
        $this->assertStringNotContainsString('profilefield_brcpf/new_field_choice', $PAGE->requires->get_end_code());
    }
}
