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
 * Textos em português do Brasil para local_cpf.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['error_inuse'] = 'Este CPF já está cadastrado para outro usuário.';
$string['error_invalid'] = 'CPF inválido. Digite os 11 números do seu CPF.';
$string['fieldshortname'] = 'Campo de perfil do CPF';
$string['fieldshortname_desc'] = 'Nome breve (shortname) do campo personalizado de perfil que guarda o CPF. O campo deve ser obrigatório, desbloqueado e visível, para que o Moodle peça o preenchimento de novo quando um CPF inválido for apagado.';
$string['fieldstatus'] = 'Conferência do campo CPF';
$string['fieldstatus_ok'] = 'O campo CPF está configurado corretamente.';
$string['pluginname'] = 'Sincronização de CPF';
$string['privacy:metadata'] = 'O plugin de sincronização de CPF não guarda dados pessoais próprios. Ele copia o CPF para o campo nativo Número de identificação.';
$string['problem_locked'] = 'O campo CPF está bloqueado. O Moodle não pede o preenchimento de campos bloqueados, então um CPF apagado nunca seria pedido de novo.';
$string['problem_maxlength'] = 'O comprimento máximo do campo CPF é {$a->current}. O Moodle corta o valor salvo nesse tamanho sem avisar, e o formato 000.000.000-00 perde os últimos dígitos. Configure pelo menos {$a->min}.';
$string['problem_nofield'] = 'Campo personalizado de perfil com nome breve "{$a}" não encontrado.';
$string['problem_required'] = 'O campo CPF não é obrigatório. O Moodle só pede o preenchimento de campos obrigatórios, então um CPF apagado não seria pedido de novo.';
$string['problem_visible'] = 'O campo CPF não está visível para o usuário. O Moodle não pede o preenchimento de campos ocultos.';
$string['signupvalidation'] = 'Validar CPF no cadastro';
$string['signupvalidation_desc'] = 'Mostra um erro no formulário de cadastro quando o CPF é inválido ou já está cadastrado, para que a conta só seja criada com um CPF válido.';
$string['task_sync_users'] = 'Conferir e sincronizar o CPF de todos os usuários';
