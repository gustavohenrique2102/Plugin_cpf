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
 * Testes da validação do campo CPF.
 *
 * @package    profilefield_brcpf
 * @copyright  2026 Escola Superior
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\profile_field_brcpf::class)]
final class field_test extends \advanced_testcase {
    /** @var \profile_field_brcpf Campo em teste. */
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
     * Valida um valor como o formulário faz.
     *
     * @param string $value
     * @return array Erros.
     */
    private function validate(string $value): array {
        return $this->field->edit_validate_field((object) ['id' => 0, 'profile_field_cpf' => $value]);
    }

    /**
     * Valores que não têm exatamente 11 dígitos.
     *
     * @return array
     */
    public static function wrong_length_provider(): array {
        return [
            '3 dígitos que viram CPF válido com zeros à esquerda' => ['191'],
            '4 dígitos que viram CPF válido com zeros à esquerda' => ['0191'],
            'CPF cortado, 9 dígitos que viram CPF válido' => ['143.890.026'],
            '8 dígitos' => ['14389002'],
            '10 dígitos (zero inicial perdido)' => ['1234567890'],
            '12 dígitos' => ['529982247251'],
        ];
    }

    /**
     * Valores sem exatamente 11 dígitos são recusados.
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
}
