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

$string['convert_confirm'] = 'Converter o campo {$a} para o tipo Campo de CPF? Só o tipo muda; os valores que os usuários digitaram são mantidos.';
$string['convert_cpffields'] = 'Campos do tipo Campo de CPF';
$string['convert_done'] = 'O campo {$a} agora é do tipo Campo de CPF.';
$string['convert_intro'] = 'O Moodle não deixa trocar o tipo de um campo de perfil que já existe. Aqui um campo de texto existente pode virar um Campo de CPF: ele mantém o nome, o nome breve, as configurações e os valores que os usuários já digitaram, e a validação do CPF é ligada. Ele pode voltar a ser texto depois.';
$string['convert_notext'] = 'Não há campos de texto.';
$string['convert_simulate'] = 'Simular a conversão';
$string['convert_textfields'] = 'Campos de texto';
$string['convert_title'] = 'Converter campos de perfil para Campo de CPF';
$string['converter_nobrcpf'] = 'Não há campos do tipo Campo de CPF.';
$string['converter_nofield'] = 'Campo de perfil não encontrado.';
$string['converter_notbrcpf'] = 'Só campos do tipo Campo de CPF podem voltar para texto. Este campo é do tipo "{$a}".';
$string['converter_nottext'] = 'Só campos de texto podem ser convertidos para Campo de CPF. Este campo é do tipo "{$a}".';
$string['cpfexists'] = 'CPF já existe';
$string['dup_accounts'] = 'Contas';
$string['dup_button'] = 'CPFs repetidos';
$string['dup_confirm'] = 'Apagar o CPF destas {$a} contas? As contas continuam existindo, mas os CPFs apagados não voltam. Se o campo for obrigatório, o Moodle pede o CPF a cada pessoa no próximo acesso.';
$string['dup_cpf'] = 'CPF';
$string['dup_done'] = 'O CPF foi apagado de {$a} contas.';
$string['dup_heading'] = 'CPFs repetidos em {$a}';
$string['dup_intro'] = 'O mesmo CPF está guardado em mais de uma conta. Enquanto ele estiver repetido, o formulário o recusa para todas essas contas ("CPF já existe"): nenhuma dessas pessoas consegue salvar o perfil, e não há como saber automaticamente quem é o dono. Apagar tira o CPF de todas essas contas; cada pessoa digita de novo e o formulário só aceita para a primeira. Se a outra for a dona verdadeira, ela procura o atendimento.';
$string['dup_none'] = 'Nenhum CPF está guardado em mais de uma conta.';
$string['invalidcpf'] = 'CPF inválido';
$string['newfield_convertbutton'] = 'Converter um campo existente';
$string['newfield_createbutton'] = 'Criar um Campo de CPF novo';
$string['newfield_hint'] = 'Se o site já guarda o CPF num campo de texto, converta esse campo: um campo novo deixaria o CPF guardado em dois lugares.';
$string['newfield_question'] = 'Como você quer adicionar o Campo de CPF?';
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
