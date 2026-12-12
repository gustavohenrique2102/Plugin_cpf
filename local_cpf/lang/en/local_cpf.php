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

$string['cpfchanged'] = 'The CPF changed while it was being checked.';
$string['enabled'] = 'Enable automatic sync';
$string['enabled_desc'] = 'When on, the ID number is updated on sign-up, profile edit, login and by the daily scheduled task. It is off after installation: first run the simulation and the execution from the command line (local/cpf/cli/sync.php), then turn it on.';
$string['event_cpf_cleared'] = 'CPF cleared';
$string['fieldshortname'] = 'CPF profile field';
$string['fieldshortname_desc'] = 'Short name of the custom profile field that holds the CPF. It must be of type "CPF input" (profilefield_brcpf), required, unlocked and visible to the user, so that Moodle asks the user to fill it in again when an invalid CPF is cleared.';
$string['fieldstatus'] = 'CPF field check';
$string['fieldstatus_ok'] = 'The CPF field is configured correctly.';
$string['pluginname'] = 'CPF to ID number';
$string['privacy:metadata'] = 'The CPF to ID number plugin does not store any personal data of its own. It copies the CPF into the standard ID number field.';
$string['problem_datatype'] = 'The CPF field is of type "{$a}". It must be of type "CPF input" (profilefield_brcpf). Nothing is synced until this is fixed.';
$string['problem_idnumberunlocked'] = 'The ID number is not locked in these enabled authentication methods: {$a}. Lock it in Site administration > Plugins > Authentication > (method) > Lock user fields. Even unlocked, the mirror puts the CPF back on the next user update.';
$string['problem_locked'] = 'The CPF field is locked. Moodle does not ask users to fill in locked fields, so a cleared CPF would never be requested again.';
$string['problem_multiplefields'] = 'There is more than one "CPF input" field. The form rejects a CPF stored in any of them, but this plugin only checks the configured field: the simulation may show as valid a CPF that the form rejects.';
$string['problem_nofield'] = 'Custom profile field with short name "{$a}" not found.';
$string['problem_novalidation'] = 'The CPF field\'s "Require validation" option is off. The form would accept invalid CPFs that the sync would then clear. Nothing is synced until it is turned on.';
$string['problem_public'] = 'The CPF field is visible to everyone. Consider "Visible to user", so that other users cannot see the CPF on the profile page.';
$string['problem_required'] = 'The CPF field is not required. Moodle only asks users to fill in required fields, so a cleared CPF would not be requested again.';
$string['problem_signup'] = 'The CPF field is not shown on the sign-up form. New users will only be asked for it on their first login.';
$string['problem_visible'] = 'The CPF field is not visible to the user. Moodle does not ask users to fill in hidden fields.';
$string['task_sync_users'] = 'Check and sync the CPF of all users';
