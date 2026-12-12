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
 * Strings for component 'profilefield_brcpf', language 'en'.
 *
 * @package   profilefield_brcpf
 * @copyright  2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['convert_confirm'] = 'Convert the field {$a} to CPF input? Only the type changes; the values users entered are kept.';
$string['convert_cpffields'] = 'CPF input fields';
$string['convert_done'] = 'The field {$a} is now a CPF input field.';
$string['convert_intro'] = 'Moodle does not let you change the type of an existing profile field. Here an existing text field can be turned into a CPF input field: it keeps its name, short name, settings and the values users already entered, and CPF validation is turned on. It can be switched back to text later.';
$string['convert_notext'] = 'There are no text fields.';
$string['convert_simulate'] = 'Simulate the conversion';
$string['convert_textfields'] = 'Text fields';
$string['convert_title'] = 'Convert profile fields to CPF input';
$string['converter_nobrcpf'] = 'There are no CPF input fields.';
$string['converter_nofield'] = 'Profile field not found.';
$string['converter_notbrcpf'] = 'Only CPF input fields can be switched back to text. This field is of type "{$a}".';
$string['converter_nottext'] = 'Only text fields can be converted to CPF input. This field is of type "{$a}".';
$string['cpfexists'] = 'CPF already exists';
$string['dup_accounts'] = 'Accounts';
$string['dup_button'] = 'Repeated CPFs';
$string['dup_confirm'] = 'Clear the CPF of these {$a} accounts? The accounts are kept, but the cleared CPFs cannot be brought back. If the field is required, Moodle asks each person for the CPF at the next login.';
$string['dup_cpf'] = 'CPF';
$string['dup_done'] = 'The CPF was cleared from {$a} accounts.';
$string['dup_heading'] = 'Repeated CPFs in {$a}';
$string['dup_intro'] = 'The same CPF is stored in more than one account. While it is repeated, the form refuses it for every one of these accounts ("CPF already exists"), so none of these people can save their profile, and there is no way to know automatically who owns the CPF. Clearing removes the CPF from all these accounts; each person types it again and the form accepts it only for the first one. If the other person is the real owner, they contact support.';
$string['dup_none'] = 'No CPF is stored in more than one account.';
$string['invalidcpf'] = 'Invalid CPF';
$string['newfield_convertbutton'] = 'Convert an existing field';
$string['newfield_createbutton'] = 'Create a new CPF input field';
$string['newfield_hint'] = 'If the site already stores CPFs in a text field, convert that field: a new field would keep the CPF in two places.';
$string['newfield_question'] = 'How do you want to add the CPF input field?';
$string['pluginname'] = 'CPF input';
$string['preview_duplicate'] = 'Repeated CPFs (accounts whose CPF is also stored for another account)';
$string['preview_empty'] = 'Empty values';
$string['preview_heading'] = 'Simulation for the field {$a}';
$string['preview_invalid'] = 'Invalid CPFs (the form will ask for a valid CPF the next time these users edit their profile)';
$string['preview_nochange'] = 'Nothing has been changed. The conversion does not change the values users entered.';
$string['preview_total'] = 'Users with a stored value';
$string['preview_valid'] = 'Valid CPFs';
$string['privacy:metadata'] = 'The CPF profile field stores CPF values in the Moodle user profile subsystem.';
$string['privacy:metadata:cpf:data'] = 'The user\'s CPF value.';
$string['privacy:metadata:cpf:dataformat'] = 'The format used to store the CPF value.';
$string['privacy:metadata:cpf:fieldid'] = 'The ID of the CPF profile field.';
$string['privacy:metadata:cpf:tableexplanation'] = 'CPF values entered by users in this profile field.';
$string['privacy:metadata:cpf:userid'] = 'The ID of the user whose CPF is stored.';
$string['requirevalidation'] = 'Require CPF validation';
$string['revert'] = 'Switch back to text';
$string['revert_confirm'] = 'Switch the field {$a} back to a text field? The values currently stored are kept, but CPF validation and the mask stop working on this field. Values that other plugins changed or deleted after the conversion are not brought back.';
$string['revert_done'] = 'The field {$a} is a text field again.';
