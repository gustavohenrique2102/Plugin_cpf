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

namespace local_cpf;

/**
 * Configurações aplicadas na instalação.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup {
    /** @var string[] Métodos de autenticação em que o idnumber é bloqueado. */
    public const AUTH_PLUGINS = ['manual', 'email'];

    /**
     * Bloqueia o campo idnumber para que o usuário não o edite no próprio perfil.
     */
    public static function lock_idnumber(): void {
        foreach (self::AUTH_PLUGINS as $auth) {
            set_config('field_lock_idnumber', 'locked', 'auth_' . $auth);
        }
    }
}
