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

$string['cpfchanged'] = 'O CPF mudou enquanto era conferido.';
$string['enabled'] = 'Ativar sincronização automática';
$string['enabled_desc'] = 'Quando ligada, o idnumber é atualizado no cadastro, na edição do perfil, no login e na tarefa agendada diária. Vem desligada na instalação: rode antes a simulação e a execução pela linha de comando (local/cpf/cli/sync.php) e só depois ligue.';
$string['event_cpf_cleared'] = 'CPF apagado';
$string['fieldshortname'] = 'Campo de perfil do CPF';
$string['fieldshortname_desc'] = 'Nome breve (shortname) do campo personalizado de perfil que guarda o CPF. Ele deve ser do tipo "CPF input" (profilefield_brcpf), obrigatório, desbloqueado e visível para o usuário, para que o Moodle peça o preenchimento de novo quando um CPF inválido for apagado.';
$string['fieldstatus'] = 'Conferência do campo CPF';
$string['fieldstatus_ok'] = 'O campo CPF está configurado corretamente.';
$string['pluginname'] = 'CPF para Número de identificação';
$string['privacy:metadata'] = 'O plugin CPF para Número de identificação não guarda dados pessoais próprios. Ele copia o CPF para o campo nativo Número de identificação.';
$string['problem_datatype'] = 'O campo CPF é do tipo "{$a}". Ele precisa ser do tipo "CPF input" (profilefield_brcpf). Nada é sincronizado enquanto isso não for corrigido.';
$string['problem_idnumberunlocked'] = 'O Número de identificação não está bloqueado nestes métodos de autenticação ativos: {$a}. Bloqueie em Administração do site > Plugins > Autenticação > (método) > Bloquear campos de usuário. Mesmo sem bloqueio, o espelho devolve o valor do CPF na próxima atualização do usuário.';
$string['problem_locked'] = 'O campo CPF está bloqueado. O Moodle não pede o preenchimento de campos bloqueados, então um CPF apagado nunca seria pedido de novo.';
$string['problem_multiplefields'] = 'Há mais de um campo do tipo "CPF input". O formulário não aceita um CPF que esteja em qualquer um deles, mas este plugin só confere o campo configurado: a simulação pode mostrar como válido um CPF que o formulário recusa.';
$string['problem_nofield'] = 'Campo personalizado de perfil com nome breve "{$a}" não encontrado.';
$string['problem_novalidation'] = 'A opção "Exigir validação" do campo CPF está desligada. O formulário aceitaria CPFs inválidos que a sincronização apagaria depois. Nada é sincronizado enquanto ela não for ligada.';
$string['problem_public'] = 'O campo CPF está visível para todos. Considere "Visível para o usuário", para que outros usuários não vejam o CPF na página de perfil.';
$string['problem_required'] = 'O campo CPF não é obrigatório. O Moodle só pede o preenchimento de campos obrigatórios, então um CPF apagado não seria pedido de novo.';
$string['problem_signup'] = 'O campo CPF não aparece no formulário de cadastro. Quem se cadastrar vai ser obrigado a preenchê-lo só no primeiro acesso.';
$string['problem_visible'] = 'O campo CPF não está visível para o usuário. O Moodle não pede o preenchimento de campos ocultos.';
$string['task_sync_users'] = 'Conferir e sincronizar o CPF de todos os usuários';
