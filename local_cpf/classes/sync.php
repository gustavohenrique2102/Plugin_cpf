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
 * - CPF repetido em mais de uma conta (dados de antes do brcpf, ou gravados
 *   fora do formulário): o campo CPF e o idnumber de TODAS essas contas são
 *   apagados, e cada pessoa digita o CPF correto no próximo acesso. Nenhuma
 *   regra automática consegue saber quem é o titular.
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
    /** @var string CPF repetido em outra conta: apagado de todas (com o idnumber). */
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
     * Lista as outras contas ativas que têm o mesmo CPF no campo CPF.
     *
     * Compara só os números, como o brcpf. O idnumber não é consultado.
     *
     * @param \stdClass $field Campo de perfil.
     * @param string $digits CPF só com números (válido).
     * @param int $userid Usuário que está sendo conferido (fica de fora).
     * @return \stdClass[] Registros de user_info_data (id, userid, data).
     */
    public static function other_accounts_with(\stdClass $field, string $digits, int $userid): array {
        global $DB;
        // Primeiro filtra no banco quem tem esses 11 números em ordem (com qualquer
        // coisa entre eles); depois confere exatamente, só com os números.
        $pattern = '%' . implode('%', str_split($digits)) . '%';
        $sql = "SELECT d.id, d.userid, d.data
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid
                   AND d.userid <> :userid
                   AND " . $DB->sql_like('d.data', ':pattern');
        $params = ['fieldid' => $field->id, 'userid' => $userid, 'pattern' => $pattern];
        $others = [];
        foreach ($DB->get_records_sql($sql, $params) as $record) {
            if (cpf::digits($record->data) === $digits) {
                $others[] = $record;
            }
        }
        return $others;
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
     * Um grupo de contas com o mesmo CPF é apagado de uma vez, na primeira conta
     * do grupo: se o lote for interrompido, nunca sobra parte do grupo.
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
        $repeated = self::count_accounts_per_cpf($field);
        // Contas já resolvidas junto com o seu grupo: [userid => status].
        $done = [];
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
            $status = $done[$userid] ?? self::process($field, $userid, $dryrun, $repeated, $done);
            $counts[$status] = ($counts[$status] ?? 0) + 1;
            if ($report) {
                $report($userid, $status);
            }
        }
        $rs->close();
        return $counts;
    }

    /**
     * Conta, numa leitura só, quantas contas ativas têm cada CPF válido do campo.
     *
     * Usado no processamento em lote, para só procurar as outras contas de um
     * CPF quando ele de fato se repete.
     *
     * @param \stdClass $field
     * @return array [cpf só com números => quantidade de contas]
     */
    private static function count_accounts_per_cpf(\stdClass $field): array {
        global $DB;
        $counts = [];
        $sql = "SELECT d.userid, d.data
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid";
        $rs = $DB->get_recordset_sql($sql, ['fieldid' => $field->id]);
        foreach ($rs as $record) {
            if (cpf::is_valid($record->data)) {
                $digits = cpf::digits($record->data);
                $counts[$digits] = ($counts[$digits] ?? 0) + 1;
            }
        }
        $rs->close();
        return $counts;
    }

    /**
     * Confere e sincroniza o CPF de um usuário.
     *
     * @param \stdClass $field
     * @param int $userid
     * @param bool $dryrun
     * @param array|null $repeated Contagem de count_accounts_per_cpf() (lote), ou null para consultar.
     * @param array|null $done Lote: recebe [userid => status] das outras contas do grupo resolvido.
     * @param bool $retry Se a gravação foi recusada porque o CPF mudou, processa de novo uma vez.
     * @return string
     */
    private static function process(
        \stdClass $field,
        int $userid,
        bool $dryrun,
        ?array $repeated = null,
        ?array &$done = null,
        bool $retry = true
    ): string {
        global $DB;

        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], 'id, idnumber');
        if (!$user) {
            return self::STATUS_EMPTY;
        }
        $data = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $field->id]) ?: null;

        if (!$data || trim($data->data) === '') {
            if ((string) $user->idnumber === '') {
                return self::STATUS_EMPTY;
            }
            if (!$dryrun) {
                self::set_idnumber($userid, '', $data, $field);
            }
            return self::STATUS_IDNUMBER_CLEARED;
        }

        if (!cpf::is_valid($data->data)) {
            if (!$dryrun && !self::clear_group([$data], $field, 'invalid')) {
                return $retry ? self::process($field, $userid, $dryrun, null, $done, false) : self::STATUS_UNCHANGED;
            }
            return self::STATUS_CLEARED_INVALID;
        }

        $digits = cpf::digits($data->data);
        $others = [];
        if ($repeated === null || ($repeated[$digits] ?? 0) > 1) {
            $others = self::other_accounts_with($field, $digits, $userid);
        }
        if ($others) {
            if (!$dryrun && !self::clear_group(array_merge([$data], $others), $field, 'duplicate')) {
                return $retry ? self::process($field, $userid, $dryrun, null, $done, false) : self::STATUS_UNCHANGED;
            }
            if ($done !== null) {
                foreach ($others as $other) {
                    $done[(int) $other->userid] = self::STATUS_CLEARED_DUPLICATE;
                }
            }
            return self::STATUS_CLEARED_DUPLICATE;
        }

        if ((string) $user->idnumber === $digits) {
            return self::STATUS_UNCHANGED;
        }
        if (!$dryrun) {
            self::set_idnumber($userid, $digits, $data, $field);
        }
        return self::STATUS_SYNCED;
    }

    /**
     * Grava o idnumber, desde que o campo CPF ainda esteja como foi conferido.
     *
     * A condição vai na própria gravação: se o usuário mudou o CPF depois da
     * leitura, nada é gravado (o evento da mudança dele atualiza o idnumber).
     *
     * Uso interno; público para os testes.
     *
     * @param int $userid
     * @param string $idnumber Novo valor.
     * @param \stdClass|null $data Registro de user_info_data como foi lido, ou null se não havia.
     * @param \stdClass $field Campo de perfil.
     */
    public static function set_idnumber(int $userid, string $idnumber, ?\stdClass $data, \stdClass $field): void {
        global $DB;
        $params = ['idnumber' => $idnumber, 'now' => time(), 'userid' => $userid];
        if ($data) {
            $condition = "EXISTS (SELECT 1 FROM {user_info_data} d
                                   WHERE d.id = :dataid
                                     AND " . $DB->sql_compare_text('d.data', 255) . " = " .
                                         $DB->sql_compare_text(':data', 255) . ")";
            $params += ['dataid' => $data->id, 'data' => $data->data];
        } else {
            $condition = "NOT EXISTS (SELECT 1 FROM {user_info_data} d
                                       WHERE d.userid = :userid2 AND d.fieldid = :fieldid)";
            $params += ['userid2' => $userid, 'fieldid' => $field->id];
        }
        $DB->execute("UPDATE {user}
                         SET idnumber = :idnumber, timemodified = :now
                       WHERE id = :userid AND $condition", $params);
        self::update_session_user($userid, null, (string) $DB->get_field('user', 'idnumber', ['id' => $userid]));
    }

    /**
     * Apaga o CPF e o idnumber de um grupo de contas, como uma unidade.
     *
     * Tudo vai numa transação. Cada exclusão só acontece se a linha lida ainda
     * existir com o mesmo valor (a condição vai na própria exclusão, que trava a
     * linha). Se alguma conta do grupo mudou ou já foi tratada por outra execução,
     * nada do grupo é apagado e retorna false; quem chamou confere de novo.
     * O idnumber só é limpo se a conta continuar sem CPF no momento da gravação.
     *
     * Uso interno; público para os testes.
     *
     * @param \stdClass[] $records Registros de user_info_data, como foram conferidos.
     * @param \stdClass $field Campo de perfil.
     * @param string $reason invalid ou duplicate.
     * @return bool true se apagou o grupo inteiro.
     */
    public static function clear_group(array $records, \stdClass $field, string $reason): bool {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        try {
            $samevalue = "id = :id AND " . $DB->sql_compare_text('data', 255) . " = " . $DB->sql_compare_text(':data', 255);
            foreach ($records as $record) {
                $params = ['id' => $record->id, 'data' => $record->data];
                // A linha lida tem que existir, com o mesmo valor. Se sumiu, outra execução já
                // tratou esta conta (e ela pode até ter digitado um CPF novo, numa linha nova).
                if (!$DB->record_exists_select('user_info_data', $samevalue, $params)) {
                    throw new \moodle_exception('cpfchanged', 'local_cpf');
                }
                $DB->execute("DELETE FROM {user_info_data} WHERE $samevalue", $params);
                if ($DB->record_exists('user_info_data', ['id' => $record->id])) {
                    throw new \moodle_exception('cpfchanged', 'local_cpf');
                }
            }
            foreach ($records as $record) {
                // O idnumber só é limpo se a conta continuar sem CPF neste momento.
                $DB->execute("UPDATE {user}
                                 SET idnumber = '', timemodified = :now
                               WHERE id = :userid
                                 AND NOT EXISTS (SELECT 1 FROM {user_info_data} d
                                                  WHERE d.userid = :userid2 AND d.fieldid = :fieldid)", [
                    'now' => time(), 'userid' => $record->userid, 'userid2' => $record->userid, 'fieldid' => $field->id,
                ]);
            }
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $changed = $e instanceof \moodle_exception && $e->errorcode === 'cpfchanged';
            try {
                // Desfaz tudo; a reversão sempre relança a exceção.
                $transaction->rollback($e);
            } catch (\Throwable $rethrown) {
                if (!$changed) {
                    throw $rethrown;
                }
            }
            return false;
        }
        foreach ($records as $record) {
            $userid = (int) $record->userid;
            self::update_session_user($userid, $field->shortname, '');
            event\cpf_cleared::create([
                'context' => \context_system::instance(),
                'relateduserid' => $userid,
                'other' => ['reason' => $reason],
            ])->trigger();
        }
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
