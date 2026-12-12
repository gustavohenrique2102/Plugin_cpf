<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Strings for component 'profilefield_brcpf', language 'pt_br'.
 *
 * @package   profilefield_brcpf
 * @copyright  2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['convert_confirm'] = 'Converter o campo {$a} para CPF input? Só o tipo muda; os valores que os usuários digitaram são mantidos.';
$string['convert_cpffields'] = 'Campos do tipo CPF input';
$string['convert_done'] = 'O campo {$a} agora é do tipo CPF input.';
$string['convert_intro'] = 'O Moodle não deixa trocar o tipo de um campo de perfil que já existe. Aqui um campo de texto existente pode virar um campo CPF input: ele mantém o nome, o nome breve, as configurações e os valores que os usuários já digitaram, e a validação do CPF é ligada. Ele pode voltar a ser texto depois.';
$string['convert_link'] = 'Converter um campo para CPF input';
$string['convert_notext'] = 'Não há campos de texto.';
$string['convert_notice'] = 'CPF input: um campo de texto existente pode ser convertido para CPF input, ou voltar a ser texto.';
$string['convert_simulate'] = 'Simular a conversão';
$string['convert_textfields'] = 'Campos de texto';
$string['convert_title'] = 'Converter campos de perfil para CPF input';
$string['converter_nobrcpf'] = 'Não há campos do tipo CPF input.';
$string['converter_nofield'] = 'Campo de perfil não encontrado.';
$string['converter_notbrcpf'] = 'Só campos do tipo CPF input podem voltar para texto. Este campo é do tipo "{$a}".';
$string['converter_nottext'] = 'Só campos de texto podem ser convertidos para CPF input. Este campo é do tipo "{$a}".';
$string['cpfexists'] = 'CPF já existe';
$string['invalidcpf'] = 'CPF inválido';
$string['pluginname'] = 'Campo de CPF';
$string['preview_duplicate'] = 'CPFs repetidos (contas cujo CPF também está em outra conta)';
$string['preview_empty'] = 'Valores vazios';
$string['preview_heading'] = 'Simulação para o campo {$a}';
$string['preview_invalid'] = 'CPFs inválidos (o formulário vai pedir um CPF válido quando esses usuários editarem o perfil)';
$string['preview_nochange'] = 'Nada foi alterado. A conversão não altera os valores que os usuários digitaram.';
$string['preview_total'] = 'Usuários com valor gravado';
$string['preview_valid'] = 'CPFs válidos';
$string['privacy:metadata'] = 'O campo de perfil CPF armazena valores de CPF no subsistema de perfil de usuário do Moodle.';
$string['privacy:metadata:cpf:data'] = 'O CPF do usuário.';
$string['privacy:metadata:cpf:dataformat'] = 'O formato usado para armazenar o CPF.';
$string['privacy:metadata:cpf:fieldid'] = 'O ID do campo de perfil CPF.';
$string['privacy:metadata:cpf:tableexplanation'] = 'Valores de CPF informados pelos usuários neste campo de perfil.';
$string['privacy:metadata:cpf:userid'] = 'O ID do usuário cujo CPF está armazenado.';
$string['requirevalidation'] = 'Exige validação do CPF';
$string['revert'] = 'Voltar para texto';
$string['revert_confirm'] = 'Voltar o campo {$a} para texto? Os valores gravados agora são mantidos, mas a validação do CPF e a máscara deixam de funcionar neste campo. Valores que outros plugins alteraram ou apagaram depois da conversão não voltam.';
$string['revert_done'] = 'O campo {$a} voltou a ser de texto.';
