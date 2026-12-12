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
 * Confere se o campo de perfil de CPF está configurado de forma que o plugin funcione.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fieldcheck {
    /** @var string Tipo de campo exigido (plugin profilefield_brcpf). */
    public const DATATYPE = 'brcpf';

    /** @var string[] Problemas que impedem a sincronização. */
    private const BLOCKING = ['nofield', 'datatype', 'novalidation'];

    /**
     * Lista os problemas de configuração do campo CPF.
     *
     * @return array [código => mensagem]; vazio se estiver tudo certo.
     */
    public static function problems(): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/lib.php');

        $field = sync::get_field();
        if (!$field) {
            return ['nofield' => get_string(
                'problem_nofield',
                'local_cpf',
                get_config('local_cpf', 'fieldshortname') ?: 'cpf'
            )];
        }
        $problems = [];
        if ($field->datatype !== self::DATATYPE) {
            $problems['datatype'] = get_string('problem_datatype', 'local_cpf', $field->datatype);
        } else if ((string) $field->param1 !== '' && (int) $field->param1 === 0) {
            // Com a validação do brcpf desligada, o formulário aceitaria CPFs que a
            // sincronização apagaria: as duas conferências têm que ser iguais.
            $problems['novalidation'] = get_string('problem_novalidation', 'local_cpf');
        }
        if (empty($field->required)) {
            $problems['required'] = get_string('problem_required', 'local_cpf');
        }
        if (!empty($field->locked)) {
            $problems['locked'] = get_string('problem_locked', 'local_cpf');
        }
        if ((int) $field->visible === (int) PROFILE_VISIBLE_NONE) {
            $problems['visible'] = get_string('problem_visible', 'local_cpf');
        }
        if ((int) $field->visible === (int) PROFILE_VISIBLE_ALL) {
            $problems['public'] = get_string('problem_public', 'local_cpf');
        }
        if (empty($field->signup)) {
            $problems['signup'] = get_string('problem_signup', 'local_cpf');
        }
        if ($DB->count_records('user_info_field', ['datatype' => self::DATATYPE]) > 1) {
            $problems['multiplefields'] = get_string('problem_multiplefields', 'local_cpf');
        }
        if ($unlocked = self::auths_without_idnumber_lock()) {
            $problems['idnumberunlocked'] = get_string('problem_idnumberunlocked', 'local_cpf', implode(', ', $unlocked));
        }
        return $problems;
    }

    /**
     * Lista os métodos de autenticação ativos em que o idnumber não está bloqueado.
     *
     * Só confere; não altera nada. Métodos sem a opção de bloqueio de campos
     * (sem a configuração field_lock_idnumber) são ignorados.
     *
     * @return string[] Nomes dos métodos.
     */
    public static function auths_without_idnumber_lock(): array {
        $unlocked = [];
        foreach (get_enabled_auth_plugins() as $auth) {
            $lock = get_config('auth_' . $auth, 'field_lock_idnumber');
            if ($lock !== false && $lock !== 'locked') {
                $unlocked[] = $auth;
            }
        }
        return $unlocked;
    }

    /**
     * Indica se a configuração impede a sincronização.
     *
     * Sem o campo do tipo CPF, o plugin poderia apagar valores que só
     * parecem inválidos por causa da configuração, então não processa nada.
     *
     * @return bool
     */
    public static function blocks_sync(): bool {
        return (bool) array_intersect(self::BLOCKING, array_keys(self::problems()));
    }
}
