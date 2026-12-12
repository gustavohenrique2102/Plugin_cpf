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
 * Faz o idnumber ser um espelho do campo de perfil CPF (tipo brcpf).
 *
 * Toda a conferência é feita no campo CPF; o idnumber nunca é consultado
 * para decidir nada, ele só recebe o resultado:
 *
 * - CPF válido e sem dono mais antigo: o idnumber recebe só os números.
 * - CPF vazio: o idnumber é apagado.
 * - CPF inválido: o campo CPF e o idnumber são apagados (o Moodle pede o
 *   preenchimento no próximo acesso).
 * - CPF igual ao de uma conta mais antiga (dados de antes do brcpf): o campo
 *   CPF e o idnumber desta conta são apagados. A conta mais antiga fica com ele.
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
    /** @var string O campo existe, mas não está configurado como CPF validado. Nada é processado. */
    public const STATUS_MISCONFIGURED = 'misconfigured';
    /** @var string Sem CPF e sem idnumber: nada a fazer (ou o usuário não existe). */
    public const STATUS_EMPTY = 'empty';
    /** @var string Sem CPF: o idnumber que havia foi apagado. */
    public const STATUS_IDNUMBER_CLEARED = 'idnumber_cleared';
    /** @var string O idnumber já tinha o CPF. */
    public const STATUS_UNCHANGED = 'unchanged';
    /** @var string CPF válido gravado no idnumber. */
    public const STATUS_SYNCED = 'synced';
    /** @var string CPF inválido apagado (com o idnumber). */
    public const STATUS_CLEARED_INVALID = 'cleared_invalid';
    /** @var string CPF de uma conta mais antiga, apagado (com o idnumber). */
    public const STATUS_CLEARED_DUPLICATE = 'cleared_duplicate';

    /**
     * Indica se a sincronização automática (eventos e tarefa agendada) está ligada.
     *
     * Ela vem desligada na instalação, para a primeira simulação e execução
     * serem feitas pela linha de comando antes de qualquer usuário ser alterado.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return (bool) get_config('local_cpf', 'enabled');
    }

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
     * Verifica se uma conta ativa mais antiga tem o mesmo CPF no campo CPF.
     *
     * Compara só os números, como o brcpf. O idnumber não é consultado.
     *
     * @param \stdClass $field Campo de perfil.
     * @param string $digits CPF só com números (válido).
     * @param int $userid Usuário que está sendo conferido.
     * @return bool
     */
    public static function has_older_owner(\stdClass $field, string $digits, int $userid): bool {
        global $DB;
        // Primeiro filtra no banco quem tem esses 11 números em ordem (com qualquer
        // coisa entre eles); depois confere exatamente, só com os números.
        $pattern = '%' . implode('%', str_split($digits)) . '%';
        $sql = "SELECT d.data
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid
                   AND d.userid < :userid
                   AND " . $DB->sql_like('d.data', ':pattern');
        $params = ['fieldid' => $field->id, 'userid' => $userid, 'pattern' => $pattern];
        foreach ($DB->get_fieldset_sql($sql, $params) as $value) {
            if (cpf::digits($value) === $digits) {
                return true;
            }
        }
        return false;
    }

    /**
     * Confere e sincroniza o CPF de um usuário.
     *
     * @param int $userid
     * @param bool $dryrun Se verdadeiro, só informa o que faria, sem gravar.
     * @return string Uma das constantes STATUS_*.
     */
    public static function process_user(int $userid, bool $dryrun = false): string {
        $field = self::get_field();
        if (!$field) {
            return self::STATUS_NO_FIELD;
        }
        if (fieldcheck::blocks_sync()) {
            return self::STATUS_MISCONFIGURED;
        }
        return self::process($field, $userid, $dryrun);
    }

    /**
     * Processa todos os usuários que têm CPF ou idnumber preenchido.
     *
     * O resultado de cada usuário depende só dos dados do campo CPF (e não da
     * ordem de processamento), então a simulação dá o mesmo resultado da execução.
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
        $owners = self::owners($field);
        $counts = [];
        $sql = "SELECT u.id
                  FROM {user} u
             LEFT JOIN {user_info_data} d ON d.userid = u.id AND d.fieldid = :fieldid
                 WHERE u.deleted = 0
                   AND (d.id IS NOT NULL OR u.idnumber <> '')
              ORDER BY u.id";
        $rs = $DB->get_recordset_sql($sql, ['fieldid' => $field->id]);
        foreach ($rs as $record) {
            $userid = (int) $record->id;
            $status = self::process($field, $userid, $dryrun, $owners);
            $counts[$status] = ($counts[$status] ?? 0) + 1;
            if ($report) {
                $report($userid, $status);
            }
        }
        $rs->close();
        return $counts;
    }

    /**
     * Calcula, numa leitura só, a conta dona de cada CPF válido do campo (a mais antiga).
     *
     * Usado no processamento em lote, para não consultar o banco uma vez por usuário.
     * As contas apagadas ou com CPF inválido no meio do lote nunca são donas, então
     * o resultado continua igual ao do processamento individual.
     *
     * @param \stdClass $field
     * @return array [cpf só com números => id da conta mais antiga]
     */
    private static function owners(\stdClass $field): array {
        global $DB;
        $owners = [];
        $sql = "SELECT d.userid, d.data
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid
              ORDER BY d.userid";
        $rs = $DB->get_recordset_sql($sql, ['fieldid' => $field->id]);
        foreach ($rs as $record) {
            if (!cpf::is_valid($record->data)) {
                continue;
            }
            $digits = cpf::digits($record->data);
            if (!isset($owners[$digits])) {
                $owners[$digits] = (int) $record->userid;
            }
        }
        $rs->close();
        return $owners;
    }

    /**
     * Confere e sincroniza o CPF de um usuário.
     *
     * @param \stdClass $field
     * @param int $userid
     * @param bool $dryrun
     * @param array|null $owners Donos já calculados por owners() (lote), ou null para consultar.
     * @param bool $retry Se a limpeza foi recusada porque o CPF mudou, processa de novo uma vez.
     * @return string
     */
    private static function process(
        \stdClass $field,
        int $userid,
        bool $dryrun,
        ?array $owners = null,
        bool $retry = true
    ): string {
        global $DB;

        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], 'id, idnumber');
        if (!$user) {
            return self::STATUS_EMPTY;
        }
        $data = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $field->id]);

        if (!$data || trim($data->data) === '') {
            if ((string) $user->idnumber === '') {
                return self::STATUS_EMPTY;
            }
            if (!$dryrun) {
                self::set_idnumber($userid, '');
            }
            return self::STATUS_IDNUMBER_CLEARED;
        }

        if (!cpf::is_valid($data->data)) {
            if (!$dryrun && !self::clear($data, $field, 'invalid')) {
                return $retry ? self::process($field, $userid, $dryrun, null, false) : self::STATUS_UNCHANGED;
            }
            return self::STATUS_CLEARED_INVALID;
        }

        $digits = cpf::digits($data->data);
        $hasolderowner = $owners !== null
            ? isset($owners[$digits]) && $owners[$digits] !== $userid
            : self::has_older_owner($field, $digits, $userid);
        if ($hasolderowner) {
            if (!$dryrun && !self::clear($data, $field, 'duplicate')) {
                return $retry ? self::process($field, $userid, $dryrun, null, false) : self::STATUS_UNCHANGED;
            }
            return self::STATUS_CLEARED_DUPLICATE;
        }

        if ((string) $user->idnumber === $digits) {
            return self::STATUS_UNCHANGED;
        }
        if (!$dryrun) {
            self::set_idnumber($userid, $digits);
        }
        return self::STATUS_SYNCED;
    }

    /**
     * Grava o idnumber e atualiza a sessão, se for o usuário logado.
     *
     * @param int $userid
     * @param string $idnumber
     */
    private static function set_idnumber(int $userid, string $idnumber): void {
        global $DB;
        $DB->update_record('user', (object) ['id' => $userid, 'idnumber' => $idnumber, 'timemodified' => time()]);
        self::update_session_user($userid, null, $idnumber);
    }

    /**
     * Apaga o CPF do campo de perfil e o idnumber, juntos, e registra o motivo no log do Moodle.
     *
     * Só apaga se o CPF gravado ainda for o que foi conferido: se o usuário o
     * corrigiu nesse meio-tempo (outra requisição), nada é apagado e retorna false.
     * O campo e o idnumber são gravados na mesma transação.
     *
     * Uso interno; público para os testes.
     *
     * @param \stdClass $data Registro de user_info_data, como foi conferido.
     * @param \stdClass $field Campo de perfil.
     * @param string $reason invalid ou duplicate.
     * @return bool true se apagou.
     */
    public static function clear(\stdClass $data, \stdClass $field, string $reason): bool {
        global $DB;
        $userid = (int) $data->userid;
        $transaction = $DB->start_delegated_transaction();
        $current = $DB->get_field('user_info_data', 'data', ['id' => $data->id]);
        if ($current === false || (string) $current !== (string) $data->data) {
            $transaction->allow_commit();
            return false;
        }
        $DB->delete_records('user_info_data', ['id' => $data->id]);
        if ((string) $DB->get_field('user', 'idnumber', ['id' => $userid]) !== '') {
            $DB->update_record('user', (object) ['id' => $userid, 'idnumber' => '', 'timemodified' => time()]);
        }
        $transaction->allow_commit();
        self::update_session_user($userid, $field->shortname, '');
        event\cpf_cleared::create([
            'context' => \context_system::instance(),
            'relateduserid' => $userid,
            'other' => ['reason' => $reason],
        ])->trigger();
        return true;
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
