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
 * Validação do CPF no formulário de cadastro (login/signup.php).
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signup {
    /**
     * Valida o CPF enviado no cadastro.
     *
     * @param array $data Dados enviados pelo formulário.
     * @return array Erros, no formato [nome do campo => mensagem].
     */
    public static function validate(array $data): array {
        $enabled = get_config('local_cpf', 'signupvalidation');
        if ($enabled !== false && !$enabled) {
            return [];
        }
        $field = sync::get_field();
        if (!$field) {
            return [];
        }
        $inputname = 'profile_field_' . $field->shortname;
        $value = trim((string) ($data[$inputname] ?? ''));
        if ($value === '') {
            // Campo vazio: quem decide é a configuração "obrigatório" do próprio campo.
            return [];
        }
        if (!cpf::is_valid($value)) {
            return [$inputname => get_string('error_invalid', 'local_cpf')];
        }
        if (sync::is_used_by_other($value, 0, $field)) {
            return [$inputname => get_string('error_inuse', 'local_cpf')];
        }
        return [];
    }
}
