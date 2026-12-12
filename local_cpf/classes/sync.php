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
 * Sincroniza o campo personalizado CPF com o campo nativo idnumber.
 *
 * - CPF válido: o campo personalizado fica no formato 000.000.000-00
 *   e o idnumber recebe só os números.
 * - CPF inválido ou já usado por outro usuário: o campo personalizado é
 *   apagado (o Moodle pede o preenchimento no próximo acesso) e o idnumber
 *   não é alterado.
 *
 * As gravações são feitas direto no banco, sem disparar eventos,
 * para não chamar o próprio observador de novo.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync {
    /** @var string O campo personalizado configurado não existe. */
    public const STATUS_NO_FIELD = 'nofield';
    /** @var string O usuário não preencheu o CPF (ou não existe). */
    public const STATUS_EMPTY = 'empty';
    /** @var string Já estava tudo certo. */
    public const STATUS_UNCHANGED = 'unchanged';
    /** @var string CPF válido gravado no idnumber. */
    public const STATUS_SYNCED = 'synced';
    /** @var string CPF inválido apagado. */
    public const STATUS_CLEARED_INVALID = 'cleared_invalid';
    /** @var string CPF já usado por outro usuário, apagado. */
    public const STATUS_CLEARED_DUPLICATE = 'cleared_duplicate';

    /**
     * Retorna o campo personalizado de CPF configurado.
     *
     * @return \stdClass|null
     */
    public static function get_field(): ?\stdClass {
        global $DB;
        $shortname = get_config('local_cpf', 'fieldshortname') ?: 'cpf';
        return $DB->get_record('user_info_field', ['shortname' => $shortname]) ?: null;
    }

    /**
     * Verifica se o CPF já pertence a outro usuário ativo.
     *
     * O dono de um CPF é quem já o tem no idnumber. Opcionalmente, também
     * compara com o campo personalizado de outros usuários, nos dois formatos
     * (usado no cadastro, para barrar CPFs ainda não sincronizados).
     *
     * @param string $cpf CPF válido, formatado ou não.
     * @param int $exceptuserid Usuário a ignorar (0 para nenhum).
     * @param \stdClass $field Campo personalizado de CPF.
     * @param bool $checkprofiledata Também procura no campo personalizado.
     * @return bool
     */
    public static function is_used_by_other(
        string $cpf,
        int $exceptuserid,
        \stdClass $field,
        bool $checkprofiledata = true
    ): bool {
        global $DB;
        $digits = cpf::digits($cpf);
        $sql = "SELECT 1
                  FROM {user} u
                 WHERE u.deleted = 0
                   AND u.id <> :userid1
                   AND u.idnumber = :digits1";
        if ($DB->record_exists_sql($sql, ['userid1' => $exceptuserid, 'digits1' => $digits])) {
            return true;
        }
        if (!$checkprofiledata) {
            return false;
        }
        $sql = "SELECT 1
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid
                   AND d.userid <> :userid
                   AND (d.data = :digits OR d.data = :formatted)";
        return $DB->record_exists_sql($sql, [
            'fieldid' => $field->id,
            'userid' => $exceptuserid,
            'digits' => $digits,
            'formatted' => cpf::format($digits),
        ]);
    }

    /**
     * Confere e sincroniza o CPF de um usuário.
     *
     * @param int $userid
     * @param bool $dryrun Se verdadeiro, só informa o que faria, sem gravar.
     * @return string Uma das constantes STATUS_*.
     */
    public static function process_user(int $userid, bool $dryrun = false): string {
        global $DB;

        $field = self::get_field();
        if (!$field) {
            return self::STATUS_NO_FIELD;
        }
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], 'id, idnumber');
        $data = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $field->id]);
        if (!$user || !$data || trim($data->data) === '') {
            return self::STATUS_EMPTY;
        }

        if (!cpf::is_valid($data->data)) {
            if (!$dryrun) {
                self::clear($data, $field);
            }
            return self::STATUS_CLEARED_INVALID;
        }

        $digits = cpf::digits($data->data);
        // Só o idnumber decide: assim quem já está sincronizado nunca perde o CPF,
        // e, entre usuários ainda não sincronizados, o primeiro processado fica com ele.
        if (self::is_used_by_other($digits, $userid, $field, false)) {
            if (!$dryrun) {
                self::clear($data, $field);
            }
            return self::STATUS_CLEARED_DUPLICATE;
        }

        $formatted = cpf::format($digits);
        if ($user->idnumber === $digits && $data->data === $formatted) {
            return self::STATUS_UNCHANGED;
        }

        if (!$dryrun) {
            if ($user->idnumber !== $digits) {
                $DB->update_record('user', (object) ['id' => $userid, 'idnumber' => $digits, 'timemodified' => time()]);
            }
            if ($data->data !== $formatted) {
                $DB->set_field('user_info_data', 'data', $formatted, ['id' => $data->id]);
            }
            self::update_session_user($userid, $field->shortname, $formatted, $digits);
        }
        return self::STATUS_SYNCED;
    }

    /**
     * Processa todos os usuários que têm o campo CPF preenchido.
     *
     * @param bool $dryrun Se verdadeiro, só informa o que faria.
     * @param callable|null $report Chamado com (int $userid, string $status) para cada usuário.
     * @return array Quantidade de usuários por status.
     */
    public static function process_all(bool $dryrun = false, ?callable $report = null): array {
        global $DB;
        $field = self::get_field();
        if (!$field) {
            return [self::STATUS_NO_FIELD => 1];
        }
        $counts = [];
        $sql = "SELECT d.userid
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid
              ORDER BY d.userid";
        $userids = $DB->get_fieldset_sql($sql, ['fieldid' => $field->id]);
        foreach ($userids as $userid) {
            $status = self::process_user((int) $userid, $dryrun);
            $counts[$status] = ($counts[$status] ?? 0) + 1;
            if ($report) {
                $report((int) $userid, $status);
            }
        }
        return $counts;
    }

    /**
     * Apaga o CPF do campo personalizado.
     *
     * @param \stdClass $data Registro de user_info_data.
     * @param \stdClass $field Campo personalizado.
     */
    private static function clear(\stdClass $data, \stdClass $field): void {
        global $DB;
        $DB->delete_records('user_info_data', ['id' => $data->id]);
        self::update_session_user((int) $data->userid, $field->shortname, '', null);
    }

    /**
     * Mantém a sessão do usuário logado igual ao banco.
     *
     * @param int $userid
     * @param string $shortname
     * @param string $cpf Valor do campo personalizado.
     * @param string|null $idnumber Novo idnumber, ou null para não mudar.
     */
    private static function update_session_user(int $userid, string $shortname, string $cpf, ?string $idnumber): void {
        global $USER;
        if (empty($USER->id) || (int) $USER->id !== $userid) {
            return;
        }
        if (!isset($USER->profile) || !is_array($USER->profile)) {
            $USER->profile = [];
        }
        $USER->profile[$shortname] = $cpf;
        if ($idnumber !== null) {
            $USER->idnumber = $idnumber;
        }
    }
}
