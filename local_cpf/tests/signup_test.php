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

namespace local_cpf;

/**
 * Testes da validação do CPF no formulário de cadastro.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(signup::class)]
final class signup_test extends \advanced_testcase {
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/login/lib.php');
        $this->resetAfterTest();
        $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text', 'shortname' => 'cpf', 'name' => 'CPF', 'required' => 1, 'signup' => 1,
        ]);
    }

    /**
     * Executa a validação como o formulário de cadastro do Moodle faz.
     *
     * @param string $cpf
     * @return array
     */
    private function validate(string $cpf): array {
        return core_login_validate_extend_signup_form(['profile_field_cpf' => $cpf, 'username' => 'novo']);
    }

    public function test_valid_unused_cpf_has_no_error(): void {
        $this->assertSame([], $this->validate('529.982.247-25'));
    }

    public function test_invalid_cpf_shows_error_on_field(): void {
        $errors = $this->validate('529.982.247');

        $this->assertArrayHasKey('profile_field_cpf', $errors);
        $this->assertSame(get_string('error_invalid', 'local_cpf'), $errors['profile_field_cpf']);
    }

    public function test_cpf_in_idnumber_of_other_user_shows_error(): void {
        $this->getDataGenerator()->create_user(['idnumber' => '52998224725']);

        $errors = $this->validate('529.982.247-25');

        $this->assertSame(get_string('error_inuse', 'local_cpf'), $errors['profile_field_cpf']);
    }

    public function test_cpf_typed_differently_by_other_user_shows_error(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $field = $DB->get_record('user_info_field', ['shortname' => 'cpf']);
        $DB->insert_record('user_info_data', (object) [
            'userid' => $user->id, 'fieldid' => $field->id, 'data' => '52998224725', 'dataformat' => 0,
        ]);

        $errors = $this->validate('529.982.247-25');

        $this->assertSame(get_string('error_inuse', 'local_cpf'), $errors['profile_field_cpf']);
    }

    public function test_empty_cpf_is_left_to_moodle(): void {
        $this->assertSame([], $this->validate(''));
    }

    public function test_validation_can_be_disabled(): void {
        set_config('signupvalidation', 0, 'local_cpf');

        $this->assertSame([], $this->validate('123'));
    }
}
