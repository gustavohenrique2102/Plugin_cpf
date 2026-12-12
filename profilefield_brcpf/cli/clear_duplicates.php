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
 * Lists, and with --execute clears, CPFs stored in more than one account.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use profilefield_brcpf\duplicates;

[$options, $unrecognized] = cli_get_params(
    ['field' => '', 'execute' => false, 'help' => false],
    ['h' => 'help']
);

if ($unrecognized) {
    cli_error(get_string('cliunknowoption', 'core_admin', implode("\n  ", $unrecognized)));
}

if ($options['help'] || $options['field'] === '') {
    echo "Lists the CPFs stored in more than one account and, with --execute, clears
the CPF from all of these accounts (the accounts are kept). Each person types the
CPF again; the form accepts it only for the first one.

Usage:
    php user/profile/field/brcpf/cli/clear_duplicates.php --field=cpf [--execute]

Options:
    --field    short name of the profile field
    --execute  clear the repeated CPFs; without it nothing is written
    -h, --help this help

";
    exit(0);
}

$field = $DB->get_record('user_info_field', ['shortname' => $options['field']]);
if (!$field) {
    cli_error(get_string('converter_nofield', 'profilefield_brcpf'));
}

$groups = duplicates::find($field->id);
if (!$groups) {
    cli_writeln(get_string('dup_none', 'profilefield_brcpf'));
    exit(0);
}
cli_writeln('cpf;userid;username');
$total = 0;
foreach ($groups as $digits => $records) {
    foreach ($records as $record) {
        cli_writeln(duplicates::mask((string) $digits) . ";{$record->userid};{$record->username}");
        $total++;
    }
}
cli_writeln("Accounts: {$total}");
if (!$options['execute']) {
    cli_writeln('Nothing was changed. Run again with --execute to clear these CPFs.');
    exit(0);
}
cli_writeln(get_string('dup_done', 'profilefield_brcpf', duplicates::clear($field->id)));
