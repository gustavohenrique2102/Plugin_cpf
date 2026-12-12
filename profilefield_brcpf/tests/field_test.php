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
 * Tests for the CPF field validation.
 *
 * @package    profilefield_brcpf
 * @copyright  2026 Thiago Serrao
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\profile_field_brcpf::class)]
final class field_test extends \advanced_testcase {
    /** @var \profile_field_brcpf Field under test. */
    private \profile_field_brcpf $field;

    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/user/profile/lib.php');
        require_once($CFG->dirroot . '/user/profile/field/brcpf/field.class.php');
        $this->resetAfterTest();
        $record = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'brcpf', 'shortname' => 'cpf', 'name' => 'CPF', 'param1' => 1,
        ]);
        $this->field = new \profile_field_brcpf($record->id, 0);
    }

    /**
     * Validates a value the way the form does.
     *
     * @param string $value
     * @return array Errors.
     */
    private function validate(string $value): array {
        return $this->field->edit_validate_field((object) ['id' => 0, 'profile_field_cpf' => $value]);
    }

    /**
     * Values without exactly 11 digits.
     *
     * @return array
     */
    public static function wrong_length_provider(): array {
        return [
            '3 digits that become a valid CPF when padded with zeros' => ['191'],
            '4 digits that become a valid CPF when padded with zeros' => ['0191'],
            'CPF cut to 9 digits that becomes a valid CPF when padded' => ['143.890.026'],
            '8 digits' => ['14389002'],
            '10 digits (leading zero lost)' => ['1234567890'],
            '12 digits' => ['529982247251'],
        ];
    }

    /**
     * Values without exactly 11 digits are rejected.
     *
     * @param string $value
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('wrong_length_provider')]
    public function test_value_without_11_digits_is_rejected(string $value): void {
        $this->assertSame(['profile_field_cpf' => get_string('invalidcpf', 'profilefield_brcpf')], $this->validate($value));
    }

    public function test_valid_cpf_is_accepted(): void {
        $this->assertSame([], $this->validate('529.982.247-25'));
        $this->assertSame([], $this->validate('52998224725'));
        $this->assertSame([], $this->validate('012.345.678-90'));
    }

    public function test_wrong_check_digit_is_rejected(): void {
        $this->assertNotEmpty($this->validate('529.982.247-26'));
    }

    public function test_text_without_digits_is_rejected(): void {
        $this->assertSame(['profile_field_cpf' => get_string('invalidcpf', 'profilefield_brcpf')], $this->validate('abc'));
        $this->assertNotEmpty($this->validate('---'));
    }

    public function test_blank_value_is_left_to_the_required_setting(): void {
        $this->assertSame([], $this->validate(''));
        $this->assertSame([], $this->validate('   '));
    }

    public function test_input_asks_for_numeric_keyboard(): void {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');
        $mform = new \MoodleQuickForm('test', 'post', '');

        $this->field->edit_field_add($mform);

        $this->assertSame('numeric', $mform->getElement('profile_field_cpf')->getAttribute('inputmode'));
    }

    public function test_unused_method_was_removed(): void {
        // The parent class has no edit_field_set_data(); Moodle never called it.
        $this->assertFalse(method_exists(\profile_field_brcpf::class, 'edit_field_set_data'));
    }
}
