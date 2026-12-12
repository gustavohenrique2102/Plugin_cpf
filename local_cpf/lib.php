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

/**
 * Funções de extensão chamadas pelo Moodle.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Valida o CPF no formulário de cadastro, sem alterar o código do Moodle.
 *
 * @param array $data Dados enviados.
 * @return array Erros.
 */
function local_cpf_validate_extend_signup_form($data) {
    return \local_cpf\signup::validate((array) $data);
}
