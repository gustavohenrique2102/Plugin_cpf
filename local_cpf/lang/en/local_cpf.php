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
 * English strings for local_cpf.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['error_inuse'] = 'This CPF is already registered to another user.';
$string['error_invalid'] = 'Invalid CPF. Enter the 11 digits of your CPF.';
$string['fieldshortname'] = 'CPF profile field';
$string['fieldshortname_desc'] = 'Short name of the custom profile field that holds the CPF. The field should be required, unlocked and visible, so that Moodle asks the user to fill it in again when an invalid CPF is cleared.';
$string['fieldstatus'] = 'CPF field check';
$string['fieldstatus_ok'] = 'The CPF field is configured correctly.';
$string['pluginname'] = 'CPF sync';
$string['privacy:metadata'] = 'The CPF sync plugin does not store any personal data of its own. It copies the CPF into the standard ID number field.';
$string['problem_locked'] = 'The CPF field is locked. Moodle does not ask users to fill in locked fields, so a cleared CPF would never be requested again.';
$string['problem_maxlength'] = 'The CPF field maximum length is {$a->current}. Moodle silently cuts the saved value to this length, so 000.000.000-00 loses its last digits. Set it to at least {$a->min}.';
$string['problem_nofield'] = 'Custom profile field with short name "{$a}" not found.';
$string['problem_required'] = 'The CPF field is not required. Moodle only asks users to fill in required fields, so a cleared CPF would not be requested again.';
$string['problem_visible'] = 'The CPF field is not visible to the user. Moodle does not ask users to fill in hidden fields.';
$string['signupvalidation'] = 'Validate CPF on signup';
$string['signupvalidation_desc'] = 'Shows an error on the signup form when the CPF is invalid or already registered, so the account is only created with a valid CPF.';
$string['task_sync_users'] = 'Check and sync the CPF of all users';
