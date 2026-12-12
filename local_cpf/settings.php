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
 * Configurações do plugin.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_cpf', get_string('pluginname', 'local_cpf'));
    $ADMIN->add('localplugins', $settings);

    // Só confere o campo quando a página de configurações é aberta.
    if ($ADMIN->fulltree) {
        $problems = \local_cpf\fieldcheck::problems();
        $status = $problems
            ? $OUTPUT->notification(implode('<br>', $problems), \core\output\notification::NOTIFY_ERROR, false)
            : $OUTPUT->notification(get_string('fieldstatus_ok', 'local_cpf'), \core\output\notification::NOTIFY_SUCCESS, false);
        $settings->add(new admin_setting_heading('local_cpf/fieldstatus', get_string('fieldstatus', 'local_cpf'), $status));
    }

    $settings->add(new admin_setting_configtext(
        'local_cpf/fieldshortname',
        get_string('fieldshortname', 'local_cpf'),
        get_string('fieldshortname_desc', 'local_cpf'),
        'cpf',
        PARAM_ALPHANUMEXT
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_cpf/signupvalidation',
        get_string('signupvalidation', 'local_cpf'),
        get_string('signupvalidation_desc', 'local_cpf'),
        1
    ));
}
