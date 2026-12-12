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
 * Confere o CPF de todos os usuários pela linha de comando.
 *
 * Por padrão só simula (não grava nada) e lista o que seria feito.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(
    ['execute' => false, 'all' => false, 'show-cpf' => false, 'help' => false],
    ['e' => 'execute', 'a' => 'all', 'h' => 'help']
);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL . '  ', $unrecognised)));
}

if ($options['help']) {
    echo "Confere o CPF de todos os usuários e sincroniza com o idnumber.

O idnumber vira um espelho do campo CPF: CPF válido vai para o idnumber
(só números); CPF vazio, inválido ou repetido (em mais de uma conta)
deixa o idnumber vazio. CPF inválido ou repetido também é apagado do campo
(o repetido, de todas as contas que o têm).

Sem opções, só SIMULA e lista os usuários que seriam alterados.

Opções:
  -e, --execute   Grava as alterações de verdade.
  -a, --all       Lista também os usuários que não precisam de alteração.
  --show-cpf      Mostra o CPF completo. Sem esta opção ele aparece mascarado
                  (***.982.247-**), porque a saída costuma ir para logs e arquivos.
  -h, --help      Mostra esta ajuda.

Exemplos:
  php local/cpf/cli/sync.php
  php local/cpf/cli/sync.php --execute
";
    exit(0);
}

$dryrun = !$options['execute'];
$field = \local_cpf\sync::get_field();
if (!$field) {
    cli_error('Campo personalizado de CPF não encontrado. Confira a configuração local_cpf | fieldshortname.');
}
if (\local_cpf\fieldcheck::blocks_sync()) {
    foreach (\local_cpf\fieldcheck::problems() as $problem) {
        cli_problem($problem);
    }
    cli_error('Nada foi processado.');
}

foreach (\local_cpf\fieldcheck::problems() as $problem) {
    cli_problem('ATENÇÃO: ' . $problem);
}

if (!\local_cpf\sync::is_enabled()) {
    cli_writeln('Sincronização automática DESLIGADA (eventos e tarefa agendada). Depois de executar, ligue em');
    cli_writeln('Administração do site > Plugins > Plugins locais > CPF para Número de identificação.');
}

cli_writeln($dryrun ? '*** SIMULAÇÃO: nada será gravado (use --execute para gravar) ***' : '*** GRAVANDO ALTERAÇÕES ***');
/**
 * Prepara um valor para uma coluna separada por ponto e vírgula.
 *
 * @param string $value
 * @return string
 */
function local_cpf_cli_column(string $value): string {
    if (strpbrk($value, ";\"\r\n") === false) {
        return $value;
    }
    return '"' . str_replace('"', '""', $value) . '"';
}

cli_writeln($options['show-cpf'] ? 'userid;username;cpf_atual;resultado' : 'userid;username;cpf_mascarado;resultado');

$report = function (int $userid, string $status) use ($DB, $field, $options): void {
    if (!$options['all'] && $status === \local_cpf\sync::STATUS_UNCHANGED) {
        return;
    }
    $username = $DB->get_field('user', 'username', ['id' => $userid]);
    $cpf = $DB->get_field('user_info_data', 'data', ['userid' => $userid, 'fieldid' => $field->id]);
    if ($cpf === false) {
        $shown = '(sem CPF)';
    } else {
        $shown = $options['show-cpf'] ? (string) $cpf : \local_cpf\cpf::mask($cpf);
    }
    $columns = [(string) $userid, (string) $username, $shown, $status];
    cli_writeln(implode(';', array_map('local_cpf_cli_column', $columns)));
};

// Na simulação o CPF é lido antes de qualquer alteração; ao gravar, o valor mostrado já é o novo.
$counts = \local_cpf\sync::process_all($dryrun, $report);

cli_writeln('');
cli_writeln('Resumo:');
foreach ($counts as $status => $count) {
    cli_writeln("  {$status}: {$count}");
}
