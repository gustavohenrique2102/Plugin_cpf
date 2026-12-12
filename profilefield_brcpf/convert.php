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
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');

use profilefield_brcpf\converter;

$action = optional_param('action', '', PARAM_ALPHA);
$fieldid = optional_param('fieldid', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

require_admin();
$context = context_system::instance();
$baseurl = new moodle_url('/user/profile/field/brcpf/convert.php');
$PAGE->set_context($context);
$PAGE->set_url($baseurl);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('convert_title', 'profilefield_brcpf'));
$PAGE->set_heading(get_string('convert_title', 'profilefield_brcpf'));
$PAGE->navbar->add(get_string('profilefields', 'admin'), new moodle_url('/user/profile/index.php'));
$PAGE->navbar->add(get_string('convert_title', 'profilefield_brcpf'));

$profilefields = new moodle_url('/user/profile/index.php');

if ($fieldid) {
    $field = $DB->get_record('user_info_field', ['id' => $fieldid], '*', MUST_EXIST);
    $fieldname = format_string($field->name) . ' (' . s($field->shortname) . ')';

    // Gravações só por POST (os botões de confirmação do Moodle enviam por POST),
    // para o sesskey nunca precisar ir na URL.
    $posted = $confirm && data_submitted();
    if ($action === 'tobrcpf' && $posted && confirm_sesskey()) {
        converter::to_brcpf($field->id);
        redirect(
            $profilefields,
            get_string('convert_done', 'profilefield_brcpf', $fieldname),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    if ($action === 'totext' && $posted && confirm_sesskey()) {
        converter::to_text($field->id);
        redirect(
            $profilefields,
            get_string('revert_done', 'profilefield_brcpf', $fieldname),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    if ($action === 'preview' && $field->datatype === 'text') {
        $preview = converter::preview($field->id);
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('preview_heading', 'profilefield_brcpf', $fieldname));
        $table = new html_table();
        $table->attributes['class'] = 'generaltable w-auto';
        foreach (['total', 'valid', 'invalid', 'duplicate', 'empty'] as $key) {
            $table->data[] = [get_string('preview_' . $key, 'profilefield_brcpf'), $preview[$key]];
        }
        echo html_writer::table($table);
        echo $OUTPUT->notification(get_string('preview_nochange', 'profilefield_brcpf'), 'info', false);
        echo $OUTPUT->confirm(
            get_string('convert_confirm', 'profilefield_brcpf', $fieldname),
            new moodle_url($baseurl, ['action' => 'tobrcpf', 'fieldid' => $field->id, 'confirm' => 1]),
            $baseurl
        );
        echo $OUTPUT->footer();
        exit;
    }

    if ($action === 'totext' && $field->datatype === 'brcpf') {
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('revert_confirm', 'profilefield_brcpf', $fieldname),
            new moodle_url($baseurl, ['action' => 'totext', 'fieldid' => $field->id, 'confirm' => 1]),
            $baseurl
        );
        echo $OUTPUT->footer();
        exit;
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('convert_title', 'profilefield_brcpf'));
echo html_writer::tag('p', get_string('convert_intro', 'profilefield_brcpf'));

/**
 * Prints a list of fields, each with one action button.
 *
 * @param array $fields Field records.
 * @param string $action Action parameter.
 * @param string $label Button label.
 * @param moodle_url $baseurl
 */
function profilefield_brcpf_field_list(array $fields, string $action, string $label, moodle_url $baseurl): void {
    global $OUTPUT;
    $table = new html_table();
    $table->attributes['class'] = 'generaltable w-auto';
    $table->head = [get_string('profilename', 'admin'), get_string('profileshortname', 'admin'), ''];
    foreach ($fields as $field) {
        $table->data[] = [
            format_string($field->name),
            s($field->shortname),
            $OUTPUT->single_button(new moodle_url($baseurl, ['action' => $action, 'fieldid' => $field->id]), $label, 'get'),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->heading(get_string('convert_textfields', 'profilefield_brcpf'), 3);
$textfields = converter::convertible_fields();
if ($textfields) {
    profilefield_brcpf_field_list($textfields, 'preview', get_string('convert_simulate', 'profilefield_brcpf'), $baseurl);
} else {
    echo html_writer::tag('p', get_string('convert_notext', 'profilefield_brcpf'));
}

echo $OUTPUT->heading(get_string('convert_cpffields', 'profilefield_brcpf'), 3);
$cpffields = converter::cpf_fields();
if ($cpffields) {
    profilefield_brcpf_field_list($cpffields, 'totext', get_string('revert', 'profilefield_brcpf'), $baseurl);
} else {
    echo html_writer::tag('p', get_string('converter_nobrcpf', 'profilefield_brcpf'));
}

echo $OUTPUT->footer();
