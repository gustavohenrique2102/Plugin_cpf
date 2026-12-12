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
 * Converts an existing profile field between "Text input" and "CPF input".
 *
 * Without --execute it only shows what is stored in the field.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use profilefield_brcpf\converter;

[$options, $unrecognized] = cli_get_params(
    ['field' => '', 'to' => 'brcpf', 'execute' => false, 'help' => false],
    ['h' => 'help']
);

if ($unrecognized) {
    cli_error(get_string('cliunknowoption', 'core_admin', implode("\n  ", $unrecognized)));
}

if ($options['help'] || $options['field'] === '') {
    echo "Converts an existing profile field to CPF input, or back to text.
The field keeps its id, short name, settings and stored values.

Usage:
    php user/profile/field/brcpf/cli/convert_field.php --field=cpf [--to=brcpf|text] [--execute]

Options:
    --field    short name of the profile field
    --to       brcpf (default) or text
    --execute  apply the change; without it nothing is written
    -h, --help this help

";
    exit(0);
}

$field = $DB->get_record('user_info_field', ['shortname' => $options['field']]);
if (!$field) {
    cli_error(get_string('converter_nofield', 'profilefield_brcpf'));
}
if (!in_array($options['to'], ['brcpf', 'text'], true)) {
    cli_error('--to must be brcpf or text.');
}

cli_writeln("Field: {$field->shortname} (type {$field->datatype})");

if ($options['to'] === 'brcpf') {
    if ($field->datatype !== 'text') {
        cli_error(get_string('converter_nottext', 'profilefield_brcpf', $field->datatype));
    }
    foreach (converter::preview($field->id) as $key => $count) {
        cli_writeln('  ' . get_string('preview_' . $key, 'profilefield_brcpf') . ": {$count}");
    }
    if (!$options['execute']) {
        cli_writeln(get_string('preview_nochange', 'profilefield_brcpf'));
        cli_writeln('Run again with --execute to convert.');
        exit(0);
    }
    converter::to_brcpf($field->id);
    cli_writeln(get_string('convert_done', 'profilefield_brcpf', $field->shortname));
} else {
    if ($field->datatype !== 'brcpf') {
        cli_error(get_string('converter_notbrcpf', 'profilefield_brcpf', $field->datatype));
    }
    if (!$options['execute']) {
        cli_writeln('Run again with --execute to switch the field back to text.');
        exit(0);
    }
    converter::to_text($field->id);
    cli_writeln(get_string('revert_done', 'profilefield_brcpf', $field->shortname));
}
