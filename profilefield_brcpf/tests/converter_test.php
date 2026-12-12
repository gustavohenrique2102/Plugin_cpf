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
 * Tests for converting an existing profile field between text and CPF input.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(converter::class)]
final class converter_test extends \advanced_testcase {
    /** @var \stdClass Existing text field holding CPFs. */
    private \stdClass $field;

    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $this->resetAfterTest();
        $this->field = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text', 'shortname' => 'cpf', 'name' => 'CPF', 'required' => 1,
            'forceunique' => 1, 'param1' => 30, 'param2' => 11, 'param3' => 0, 'param4' => '', 'param5' => '',
        ]);
    }

    /**
     * Creates a user with the given value stored in the field.
     *
     * @param string $value
     * @return int
     */
    private function user_with_cpf(string $value): int {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $DB->insert_record('user_info_data', (object) [
            'userid' => $user->id, 'fieldid' => $this->field->id, 'data' => $value, 'dataformat' => 0,
        ]);
        return (int) $user->id;
    }

    /**
     * Reloads the field from the database.
     *
     * @return \stdClass
     */
    private function reload(): \stdClass {
        global $DB;
        return $DB->get_record('user_info_field', ['id' => $this->field->id]);
    }

    public function test_text_field_is_converted_in_place_keeping_settings_and_data(): void {
        global $DB;
        $userid = $this->user_with_cpf('529.982.247-25');

        converter::to_brcpf($this->field->id);

        $field = $this->reload();
        $this->assertSame('brcpf', $field->datatype);
        $this->assertSame('1', (string) $field->param1);
        $this->assertSame('cpf', $field->shortname);
        $this->assertSame('CPF', $field->name);
        $this->assertSame('1', (string) $field->required);
        $this->assertSame(1, $DB->count_records('user_info_field'));
        $this->assertSame('529.982.247-25', $DB->get_field('user_info_data', 'data', ['userid' => $userid]));
    }

    public function test_converted_field_validates_cpf(): void {
        converter::to_brcpf($this->field->id);

        $formfield = profile_get_user_field('brcpf', $this->field->id, 0);
        $errors = $formfield->edit_validate_field((object) ['id' => 0, 'profile_field_cpf' => '529.982.247']);

        $this->assertArrayHasKey('profile_field_cpf', $errors);
    }

    public function test_revert_restores_text_settings_with_room_for_a_formatted_cpf(): void {
        converter::to_brcpf($this->field->id);

        converter::to_text($this->field->id);

        $field = $this->reload();
        $this->assertSame('text', $field->datatype);
        $this->assertSame('30', (string) $field->param1);
        // A maximum length of 11 cut off CPFs typed with dots and dash.
        $this->assertSame('14', (string) $field->param2);
        $this->assertSame('0', (string) $field->param3);
    }

    public function test_revert_without_backup_uses_default_text_settings(): void {
        global $DB;
        $DB->set_field('user_info_field', 'datatype', 'brcpf', ['id' => $this->field->id]);

        converter::to_text($this->field->id);

        $field = $this->reload();
        $this->assertSame('text', $field->datatype);
        $this->assertSame('30', (string) $field->param1);
        $this->assertSame('2048', (string) $field->param2);
    }

    public function test_field_already_converted_is_refused(): void {
        converter::to_brcpf($this->field->id);

        $this->expectException(\moodle_exception::class);
        converter::to_brcpf($this->field->id);
    }

    public function test_field_of_other_type_is_refused(): void {
        global $DB;
        $DB->set_field('user_info_field', 'datatype', 'menu', ['id' => $this->field->id]);

        $this->expectException(\moodle_exception::class);
        converter::to_brcpf($this->field->id);
    }

    public function test_revert_of_text_field_is_refused(): void {
        $this->expectException(\moodle_exception::class);
        converter::to_text($this->field->id);
    }

    public function test_missing_field_is_refused(): void {
        $this->expectException(\moodle_exception::class);
        converter::to_brcpf($this->field->id + 100);
    }

    public function test_conversion_is_logged(): void {
        $sink = $this->redirectEvents();

        converter::to_brcpf($this->field->id);

        $events = array_filter($sink->get_events(), fn($e) => $e instanceof \core\event\user_info_field_updated);
        $this->assertCount(1, $events);
    }

    public function test_preview_counts_values_and_changes_nothing(): void {
        global $DB;
        $this->user_with_cpf('529.982.247-25');
        $this->user_with_cpf('529.982.247');
        $this->user_with_cpf('52998224725');
        $this->user_with_cpf('111.444.777-35');
        $this->user_with_cpf('');

        $preview = converter::preview($this->field->id);

        $this->assertSame(5, $preview['total']);
        // Every account that shares a CPF with another one counts as repeated.
        $this->assertSame(1, $preview['valid']);
        $this->assertSame(1, $preview['invalid']);
        $this->assertSame(2, $preview['duplicate']);
        $this->assertSame(1, $preview['empty']);
        $this->assertSame('text', $this->reload()->datatype);
        $this->assertSame(5, $DB->count_records('user_info_data', ['fieldid' => $this->field->id]));
    }

    public function test_preview_ignores_deleted_users(): void {
        global $DB;
        $old = $this->user_with_cpf('52998224725');
        $DB->set_field('user', 'deleted', 1, ['id' => $old]);
        $this->user_with_cpf('529.982.247-25');

        $preview = converter::preview($this->field->id);

        $this->assertSame(1, $preview['valid']);
        $this->assertSame(0, $preview['duplicate']);
    }

    public function test_only_text_fields_are_offered_for_conversion(): void {
        $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'menu', 'shortname' => 'cor', 'name' => 'Cor', 'param1' => "a\nb",
        ]);

        $this->assertSame([(int) $this->field->id], array_keys(converter::convertible_fields()));
    }
}
