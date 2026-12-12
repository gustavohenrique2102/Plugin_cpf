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
 * Liga o CPF do campo de perfil (tipo brcpf) ao campo nativo idnumber.
 *
 * - CPF válido: o idnumber recebe só os números. O campo de perfil não é alterado.
 * - CPF inválido ou já usado por outro usuário: o campo de perfil é apagado
 *   (o Moodle pede o preenchimento no próximo acesso) e o idnumber não é alterado.
 *
 * As gravações são feitas direto no banco, sem disparar eventos de usuário,
 * para não chamar o próprio observador de novo.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync {
    /** @var string O campo de perfil configurado não existe. */
    public const STATUS_NO_FIELD = 'nofield';
    /** @var string O campo existe, mas não é do tipo CPF (brcpf). Nada é processado. */
    public const STATUS_MISCONFIGURED = 'misconfigured';
    /** @var string O usuário não preencheu o CPF (ou não existe). */
    public const STATUS_EMPTY = 'empty';
    /** @var string O idnumber já tinha o CPF. */
    public const STATUS_UNCHANGED = 'unchanged';
    /** @var string CPF válido gravado no idnumber. */
    public const STATUS_SYNCED = 'synced';
    /** @var string CPF inválido apagado. */
    public const STATUS_CLEARED_INVALID = 'cleared_invalid';
    /** @var string CPF já usado por outro usuário, apagado. */
    public const STATUS_CLEARED_DUPLICATE = 'cleared_duplicate';

    /**
     * Retorna o campo de perfil de CPF configurado.
     *
     * @return \stdClass|null
     */
    public static function get_field(): ?\stdClass {
        global $DB;
        $shortname = get_config('local_cpf', 'fieldshortname') ?: 'cpf';
        return $DB->get_record('user_info_field', ['shortname' => $shortname]) ?: null;
    }

    /**
     * Verifica se o CPF já está no idnumber de outro usuário ativo.
     *
     * O dono de um CPF é quem já o tem no idnumber.
     *
     * @param string $digits CPF só com números.
     * @param int $exceptuserid Usuário a ignorar.
     * @return bool
     */
    public static function is_used_by_other(string $digits, int $exceptuserid): bool {
        global $DB;
        $sql = "SELECT 1
                  FROM {user} u
                 WHERE u.deleted = 0
                   AND u.id <> :userid
                   AND u.idnumber = :digits";
        return $DB->record_exists_sql($sql, ['userid' => $exceptuserid, 'digits' => $digits]);
    }

    /**
     * Confere e sincroniza o CPF de um usuário.
     *
     * @param int $userid
     * @param bool $dryrun Se verdadeiro, só informa o que faria, sem gravar.
     * @return string Uma das constantes STATUS_*.
     */
    public static function process_user(int $userid, bool $dryrun = false): string {
        $claimed = [];
        return self::process($userid, $dryrun, $claimed);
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
        if (fieldcheck::blocks_sync()) {
            return [self::STATUS_MISCONFIGURED => 1];
        }
        $counts = [];
        // CPFs já atribuídos nesta rodada. Na simulação nada é gravado, então é isto
        // que faz a simulação prever os duplicados exatamente como a execução.
        $claimed = [];
        $sql = "SELECT d.userid
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid
              ORDER BY d.userid";
        $rs = $DB->get_recordset_sql($sql, ['fieldid' => $field->id]);
        foreach ($rs as $record) {
            $userid = (int) $record->userid;
            $status = self::process($userid, $dryrun, $claimed);
            $counts[$status] = ($counts[$status] ?? 0) + 1;
            if ($report) {
                $report($userid, $status);
            }
        }
        $rs->close();
        return $counts;
    }

    /**
     * Confere e sincroniza o CPF de um usuário.
     *
     * @param int $userid
     * @param bool $dryrun
     * @param array $claimed [cpf => userid] já atribuídos nesta rodada.
     * @return string
     */
    private static function process(int $userid, bool $dryrun, array &$claimed): string {
        global $DB;

        $field = self::get_field();
        if (!$field) {
            return self::STATUS_NO_FIELD;
        }
        if (fieldcheck::blocks_sync()) {
            return self::STATUS_MISCONFIGURED;
        }
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], 'id, idnumber');
        $data = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $field->id]);
        if (!$user || !$data || trim($data->data) === '') {
            return self::STATUS_EMPTY;
        }

        if (!cpf::is_valid($data->data)) {
            if (!$dryrun) {
                self::clear($data, $field, 'invalid');
            }
            return self::STATUS_CLEARED_INVALID;
        }

        $digits = cpf::digits($data->data);
        $claimedbyother = isset($claimed[$digits]) && $claimed[$digits] !== $userid;
        if ($claimedbyother || self::is_used_by_other($digits, $userid)) {
            if (!$dryrun) {
                self::clear($data, $field, 'duplicate');
            }
            return self::STATUS_CLEARED_DUPLICATE;
        }
        $claimed[$digits] = $userid;

        if ($user->idnumber === $digits) {
            return self::STATUS_UNCHANGED;
        }
        if (!$dryrun) {
            $DB->update_record('user', (object) ['id' => $userid, 'idnumber' => $digits, 'timemodified' => time()]);
            self::update_session_user($userid, null, $digits);
        }
        return self::STATUS_SYNCED;
    }

    /**
     * Apaga o CPF do campo de perfil e registra o motivo no log do Moodle.
     *
     * @param \stdClass $data Registro de user_info_data.
     * @param \stdClass $field Campo de perfil.
     * @param string $reason invalid ou duplicate.
     */
    private static function clear(\stdClass $data, \stdClass $field, string $reason): void {
        global $DB;
        $DB->delete_records('user_info_data', ['id' => $data->id]);
        self::update_session_user((int) $data->userid, $field->shortname, null);
        event\cpf_cleared::create([
            'context' => \context_system::instance(),
            'relateduserid' => (int) $data->userid,
            'other' => ['reason' => $reason],
        ])->trigger();
    }

    /**
     * Mantém a sessão do usuário logado igual ao banco.
     *
     * @param int $userid
     * @param string|null $clearedshortname Campo apagado, ou null.
     * @param string|null $idnumber Novo idnumber, ou null para não mudar.
     */
    private static function update_session_user(int $userid, ?string $clearedshortname, ?string $idnumber): void {
        global $USER;
        if (empty($USER->id) || (int) $USER->id !== $userid) {
            return;
        }
        if ($clearedshortname !== null && isset($USER->profile) && is_array($USER->profile)) {
            $USER->profile[$clearedshortname] = '';
        }
        if ($idnumber !== null) {
            $USER->idnumber = $idnumber;
        }
    }
}
