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
 * Testes da sincronização do CPF com o campo idnumber.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(sync::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
final class sync_test extends \advanced_testcase {
    /** @var \stdClass Campo personalizado CPF. */
    private \stdClass $field;

    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/user/profile/lib.php');
        require_once($CFG->dirroot . '/user/lib.php');
        $this->resetAfterTest();
        // Sem a transação do PHPUnit, como em produção: os observadores (internal = false)
        // rodam na hora, e a reversão da limpeza de um grupo é aplicada de verdade.
        $this->preventResetByRollback();
        set_config('enabled', 1, 'local_cpf');
        $this->field = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'brcpf',
            'shortname' => 'cpf',
            'name' => 'CPF',
            'required' => 1,
        ]);
    }

    /**
     * Grava o valor do campo CPF direto no banco, sem disparar eventos.
     *
     * @param int $userid
     * @param string $value
     */
    private function set_cpf_raw(int $userid, string $value): void {
        global $DB;
        $DB->delete_records('user_info_data', ['userid' => $userid, 'fieldid' => $this->field->id]);
        $DB->insert_record('user_info_data', (object) [
            'userid' => $userid, 'fieldid' => $this->field->id, 'data' => $value, 'dataformat' => 0,
        ]);
    }

    /**
     * Lê o valor gravado do campo CPF (null se não houver registro).
     *
     * @param int $userid
     * @return string|null
     */
    private function get_cpf(int $userid): ?string {
        global $DB;
        $value = $DB->get_field('user_info_data', 'data', ['userid' => $userid, 'fieldid' => $this->field->id]);
        return $value === false ? null : $value;
    }

    /**
     * Lê o idnumber gravado.
     *
     * @param int $userid
     * @return string
     */
    private function get_idnumber(int $userid): string {
        global $DB;
        return $DB->get_field('user', 'idnumber', ['id' => $userid]);
    }

    /**
     * Cria um usuário sem CPF.
     *
     * O idnumber, se informado, é gravado direto no banco depois da criação,
     * porque o evento de criação já espelha o CPF (vazio) no idnumber.
     *
     * @param array $record
     * @return \stdClass
     */
    private function create_plain_user(array $record = []): \stdClass {
        global $DB;
        $idnumber = $record['idnumber'] ?? null;
        unset($record['idnumber']);
        $user = $this->getDataGenerator()->create_user($record);
        if ($idnumber !== null) {
            $DB->set_field('user', 'idnumber', $idnumber, ['id' => $user->id]);
        }
        return $user;
    }

    public function test_valid_cpf_fills_idnumber_and_keeps_field(): void {
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '52998224725');

        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($user->id));

        $this->assertSame('52998224725', $this->get_idnumber($user->id));
        $this->assertSame('52998224725', $this->get_cpf($user->id));
    }

    public function test_formatted_cpf_fills_idnumber_with_digits_only(): void {
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '529.982.247-25');

        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($user->id));

        $this->assertSame('52998224725', $this->get_idnumber($user->id));
        $this->assertSame('529.982.247-25', $this->get_cpf($user->id));
    }

    public function test_changed_cpf_replaces_idnumber(): void {
        $user = $this->create_plain_user(['idnumber' => '52998224725']);
        $this->set_cpf_raw($user->id, '11144477735');

        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($user->id));

        $this->assertSame('11144477735', $this->get_idnumber($user->id));
    }

    public function test_idnumber_typed_by_hand_is_overwritten_by_cpf(): void {
        $user = $this->create_plain_user(['idnumber' => 'MATRICULA-1']);
        $this->set_cpf_raw($user->id, '52998224725');

        sync::process_user($user->id);

        $this->assertSame('52998224725', $this->get_idnumber($user->id));
    }

    public function test_invalid_cpf_clears_field_and_idnumber(): void {
        $user = $this->create_plain_user(['idnumber' => '52998224725']);
        $this->set_cpf_raw($user->id, '529.982.247');

        $this->assertSame(sync::STATUS_CLEARED_INVALID, sync::process_user($user->id));

        $this->assertNull($this->get_cpf($user->id));
        $this->assertSame('', $this->get_idnumber($user->id));
    }

    public function test_cleared_cpf_forces_profile_update(): void {
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '000.000.000-00');

        sync::process_user($user->id);

        $this->assertFalse(profile_has_required_custom_fields_set($user->id));
    }

    public function test_empty_cpf_clears_idnumber(): void {
        $user = $this->create_plain_user(['idnumber' => '52998224725']);

        $this->assertSame(sync::STATUS_IDNUMBER_CLEARED, sync::process_user($user->id));

        $this->assertSame('', $this->get_idnumber($user->id));
    }

    public function test_blank_cpf_clears_idnumber(): void {
        $user = $this->create_plain_user(['idnumber' => '52998224725']);
        $this->set_cpf_raw($user->id, '  ');

        $this->assertSame(sync::STATUS_IDNUMBER_CLEARED, sync::process_user($user->id));

        $this->assertSame('', $this->get_idnumber($user->id));
    }

    public function test_empty_cpf_and_empty_idnumber_is_nothing_to_do(): void {
        $user = $this->create_plain_user();

        $this->assertSame(sync::STATUS_EMPTY, sync::process_user($user->id));
    }

    public function test_already_synced_user_is_unchanged(): void {
        $user = $this->create_plain_user(['idnumber' => '52998224725']);
        $this->set_cpf_raw($user->id, '529.982.247-25');

        $this->assertSame(sync::STATUS_UNCHANGED, sync::process_user($user->id));
    }

    public function test_idnumber_of_other_user_is_never_checked(): void {
        $this->create_plain_user(['idnumber' => '52998224725']);
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '52998224725');

        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($user->id));

        $this->assertSame('52998224725', $this->get_cpf($user->id));
    }

    public function test_duplicated_cpf_is_cleared_from_every_account(): void {
        $first = $this->create_plain_user(['idnumber' => '11144477735']);
        $second = $this->create_plain_user();
        $third = $this->create_plain_user();
        $this->set_cpf_raw($first->id, '111.444.777-35');
        $this->set_cpf_raw($second->id, '11144477735');
        $this->set_cpf_raw($third->id, '11144477735');

        // Basta processar uma das contas: todas com o mesmo CPF são apagadas.
        $this->assertSame(sync::STATUS_CLEARED_DUPLICATE, sync::process_user($second->id));

        foreach ([$first, $second, $third] as $user) {
            $this->assertNull($this->get_cpf($user->id));
            $this->assertSame('', $this->get_idnumber($user->id));
            $this->assertFalse(profile_has_required_custom_fields_set($user->id));
        }
    }

    public function test_cpf_with_extra_characters_counts_as_duplicate(): void {
        $first = $this->create_plain_user();
        $second = $this->create_plain_user();
        $this->set_cpf_raw($first->id, ' 529 982 247 25 ');
        $this->set_cpf_raw($second->id, '52998224725');

        $this->assertSame(sync::STATUS_CLEARED_DUPLICATE, sync::process_user($second->id));

        $this->assertNull($this->get_cpf($first->id));
    }

    public function test_other_accounts_cpf_is_not_cleared_in_dry_run(): void {
        $first = $this->create_plain_user();
        $second = $this->create_plain_user();
        $this->set_cpf_raw($first->id, '52998224725');
        $this->set_cpf_raw($second->id, '52998224725');

        $this->assertSame(sync::STATUS_CLEARED_DUPLICATE, sync::process_user($second->id, true));

        $this->assertSame('52998224725', $this->get_cpf($first->id));
        $this->assertSame('52998224725', $this->get_cpf($second->id));
    }

    public function test_cpf_of_deleted_user_is_not_a_duplicate(): void {
        global $DB;
        $old = $this->create_plain_user();
        $this->set_cpf_raw($old->id, '52998224725');
        // Simula um registro que sobrou de um usuário apagado.
        $DB->set_field('user', 'deleted', 1, ['id' => $old->id]);
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '52998224725');

        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($user->id));
    }

    public function test_process_all_clears_duplicates_and_mirrors_everyone(): void {
        $first = $this->create_plain_user();
        $second = $this->create_plain_user();
        $nocpf = $this->create_plain_user(['idnumber' => '99999999999']);
        $this->set_cpf_raw($first->id, '11144477735');
        $this->set_cpf_raw($second->id, '111.444.777-35');

        $counts = sync::process_all();

        $this->assertSame([sync::STATUS_CLEARED_DUPLICATE => 2, sync::STATUS_IDNUMBER_CLEARED => 1], $counts);
        $this->assertNull($this->get_cpf($first->id));
        $this->assertSame('', $this->get_idnumber($first->id));
        $this->assertNull($this->get_cpf($second->id));
        $this->assertSame('', $this->get_idnumber($nocpf->id));
    }

    /**
     * Cenário em que a simulação antiga errava: o idnumber de um usuário
     * guardava um CPF que ele já trocou no campo.
     */
    public function test_dry_run_gives_same_result_as_execution(): void {
        $a = $this->create_plain_user(['idnumber' => '52998224725']);
        $b = $this->create_plain_user();
        $c = $this->create_plain_user();
        $d = $this->create_plain_user(['idnumber' => '12345']);
        $this->set_cpf_raw($a->id, '11144477735');
        $this->set_cpf_raw($b->id, '529.982.247-25');
        $this->set_cpf_raw($c->id, '52998224725');
        $this->set_cpf_raw($d->id, '529.982');

        $simulated = [];
        $dryrun = sync::process_all(true, function (int $userid, string $status) use (&$simulated): void {
            $simulated[$userid] = $status;
        });
        $this->assertSame('52998224725', $this->get_idnumber($a->id));
        $this->assertSame('52998224725', $this->get_cpf($c->id));

        $executed = [];
        $real = sync::process_all(false, function (int $userid, string $status) use (&$executed): void {
            $executed[$userid] = $status;
        });

        $this->assertSame($executed, $simulated);
        $this->assertSame($real, $dryrun);
        $this->assertSame(sync::STATUS_SYNCED, $executed[$a->id]);
        $this->assertSame(sync::STATUS_CLEARED_DUPLICATE, $executed[$b->id]);
        $this->assertSame(sync::STATUS_CLEARED_DUPLICATE, $executed[$c->id]);
        $this->assertSame(sync::STATUS_CLEARED_INVALID, $executed[$d->id]);
    }

    public function test_field_not_of_type_cpf_blocks_sync(): void {
        global $DB;
        $DB->set_field('user_info_field', 'datatype', 'text', ['id' => $this->field->id]);
        $user = $this->create_plain_user(['idnumber' => '52998224725']);
        $this->set_cpf_raw($user->id, '123');

        $this->assertSame(sync::STATUS_MISCONFIGURED, sync::process_user($user->id));
        $this->assertSame([sync::STATUS_MISCONFIGURED => 1], sync::process_all());
        $this->assertSame('123', $this->get_cpf($user->id));
        $this->assertSame('52998224725', $this->get_idnumber($user->id));
    }

    public function test_field_without_cpf_validation_blocks_sync(): void {
        global $DB;
        $DB->set_field('user_info_field', 'param1', '0', ['id' => $this->field->id]);
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '123');

        $this->assertSame(sync::STATUS_MISCONFIGURED, sync::process_user($user->id));
        $this->assertSame('123', $this->get_cpf($user->id));
    }

    public function test_cleared_cpf_is_logged_with_reason_and_without_cpf(): void {
        $other = $this->create_plain_user();
        $invalid = $this->create_plain_user();
        $duplicate = $this->create_plain_user();
        $this->set_cpf_raw($other->id, '52998224725');
        $this->set_cpf_raw($invalid->id, '529.982.247');
        $this->set_cpf_raw($duplicate->id, '52998224725');
        $sink = $this->redirectEvents();

        sync::process_user($invalid->id);
        sync::process_user($duplicate->id);
        sync::process_user($invalid->id, true);

        $events = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_cpf\event\cpf_cleared
        ));
        // Um evento para o inválido e um para cada conta com o CPF repetido.
        $this->assertCount(3, $events);
        $this->assertSame((int) $invalid->id, (int) $events[0]->relateduserid);
        $this->assertSame('invalid', $events[0]->other['reason']);
        $this->assertSame('duplicate', $events[1]->other['reason']);
        $this->assertSame('duplicate', $events[2]->other['reason']);
        $this->assertEqualsCanonicalizing(
            [(int) $duplicate->id, (int) $other->id],
            [(int) $events[1]->relateduserid, (int) $events[2]->relateduserid]
        );
        $this->assertStringNotContainsString('529', json_encode($events[0]->get_data()));
        $this->assertStringNotContainsString('529', $events[0]->get_description());
    }

    public function test_dry_run_changes_nothing(): void {
        $user = $this->create_plain_user(['idnumber' => '52998224725']);
        $this->set_cpf_raw($user->id, '529.982.247');
        $nocpf = $this->create_plain_user(['idnumber' => '11144477735']);

        $this->assertSame(sync::STATUS_CLEARED_INVALID, sync::process_user($user->id, true));
        $this->assertSame(sync::STATUS_IDNUMBER_CLEARED, sync::process_user($nocpf->id, true));

        $this->assertSame('529.982.247', $this->get_cpf($user->id));
        $this->assertSame('52998224725', $this->get_idnumber($user->id));
        $this->assertSame('11144477735', $this->get_idnumber($nocpf->id));
    }

    public function test_missing_profile_field_is_reported(): void {
        $user = $this->create_plain_user();
        set_config('fieldshortname', 'naoexiste', 'local_cpf');

        $this->assertSame(sync::STATUS_NO_FIELD, sync::process_user($user->id));
    }

    public function test_configured_shortname_is_used(): void {
        $field = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'brcpf', 'shortname' => 'CPF', 'name' => 'CPF maiúsculo',
        ]);
        set_config('fieldshortname', 'CPF', 'local_cpf');
        $user = $this->create_plain_user();
        $this->field = $field;
        $this->set_cpf_raw($user->id, '52998224725');

        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($user->id));
        $this->assertSame('52998224725', $this->get_idnumber($user->id));
    }

    public function test_current_session_user_is_updated(): void {
        global $USER;
        $user = $this->create_plain_user();
        $this->setUser($user);
        $this->set_cpf_raw($user->id, '52998224725');

        sync::process_user($user->id);
        $this->assertSame('52998224725', $USER->idnumber);

        $this->set_cpf_raw($user->id, '123');
        sync::process_user($user->id);
        $this->assertSame('', $USER->idnumber);
    }

    public function test_user_created_event_triggers_sync(): void {
        $user = $this->create_plain_user(['profile_field_cpf' => '529.982.247']);

        $this->assertNull($this->get_cpf($user->id));
    }

    public function test_user_updated_event_triggers_sync(): void {
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '52998224725');

        \core\event\user_updated::create_from_userid($user->id)->trigger();

        $this->assertSame('52998224725', $this->get_idnumber($user->id));
    }

    public function test_user_loggedin_event_triggers_sync(): void {
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '52998224725');

        \core\event\user_loggedin::create([
            'userid' => $user->id,
            'objectid' => $user->id,
            'other' => ['username' => $user->username],
        ])->trigger();

        $this->assertSame('52998224725', $this->get_idnumber($user->id));
    }

    public function test_error_description_hides_query_parameters(): void {
        $e = new \dml_write_exception('dmlwriteexception', 'UPDATE {user} SET idnumber = ?', ['52998224725']);

        $description = observer::describe_error($e);

        $this->assertStringNotContainsString('52998224725', $description);
        $this->assertStringContainsString('dml_write_exception', $description);
    }

    public function test_scheduled_task_processes_all_users(): void {
        $valid = $this->create_plain_user();
        $invalid = $this->create_plain_user(['idnumber' => '11144477735']);
        $this->set_cpf_raw($valid->id, '52998224725');
        $this->set_cpf_raw($invalid->id, '123');

        $task = new task\sync_users();
        ob_start();
        $task->execute();
        ob_end_clean();

        $this->assertSame('52998224725', $this->get_idnumber($valid->id));
        $this->assertNull($this->get_cpf($invalid->id));
        $this->assertSame('', $this->get_idnumber($invalid->id));
    }

    public function test_events_do_nothing_while_automatic_sync_is_off(): void {
        set_config('enabled', 0, 'local_cpf');
        $user = $this->create_plain_user(['idnumber' => 'X']);
        $this->set_cpf_raw($user->id, '123');

        \core\event\user_updated::create_from_userid($user->id)->trigger();

        $this->assertSame('123', $this->get_cpf($user->id));
        $this->assertSame('X', $this->get_idnumber($user->id));
    }

    public function test_scheduled_task_does_nothing_while_automatic_sync_is_off(): void {
        set_config('enabled', 0, 'local_cpf');
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '123');

        $task = new task\sync_users();
        ob_start();
        $task->execute();
        ob_end_clean();

        $this->assertSame('123', $this->get_cpf($user->id));
    }

    public function test_command_line_sync_works_while_automatic_sync_is_off(): void {
        set_config('enabled', 0, 'local_cpf');
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '52998224725');

        sync::process_all();

        $this->assertSame('52998224725', $this->get_idnumber($user->id));
    }

    public function test_cpf_corrected_meanwhile_is_not_cleared(): void {
        global $DB;
        $user = $this->create_plain_user(['idnumber' => '11144477735']);
        $this->set_cpf_raw($user->id, '529.982.247');
        // Registro como foi lido antes de o usuário corrigir o CPF em outra requisição.
        $stale = $DB->get_record('user_info_data', ['userid' => $user->id, 'fieldid' => $this->field->id]);
        $DB->set_field('user_info_data', 'data', '52998224725', ['id' => $stale->id]);

        $this->assertFalse(sync::clear_group([$stale], $this->field, 'invalid'));

        $this->assertSame('52998224725', $this->get_cpf($user->id));
        $this->assertSame('11144477735', $this->get_idnumber($user->id));
    }

    public function test_clear_removes_field_and_idnumber_together(): void {
        global $DB;
        $user = $this->create_plain_user(['idnumber' => '11144477735']);
        $this->set_cpf_raw($user->id, '529.982.247');
        $data = $DB->get_record('user_info_data', ['userid' => $user->id, 'fieldid' => $this->field->id]);

        $this->assertTrue(sync::clear_group([$data], $this->field, 'invalid'));

        $this->assertNull($this->get_cpf($user->id));
        $this->assertSame('', $this->get_idnumber($user->id));
    }

    public function test_process_all_finds_duplicates_without_one_query_per_user(): void {
        global $DB;
        $users = [];
        for ($i = 0; $i < 20; $i++) {
            $users[$i] = $this->create_plain_user();
            $this->set_cpf_raw($users[$i]->id, $i < 2 ? '52998224725' : cpf_test::valid_cpf_for($i));
        }
        $reads = $DB->perf_get_reads();

        $counts = sync::process_all(true);

        $this->assertSame([sync::STATUS_CLEARED_DUPLICATE => 2, sync::STATUS_SYNCED => 18], $counts);
        // Duas leituras por usuário (usuário e CPF) mais algumas fixas; consultar as
        // outras contas uma vez por usuário daria três por usuário.
        $this->assertLessThanOrEqual(2 * 20 + 15, $DB->perf_get_reads() - $reads);
    }

    public function test_interrupted_batch_never_leaves_part_of_a_repeated_group(): void {
        $first = $this->create_plain_user();
        $second = $this->create_plain_user();
        $this->set_cpf_raw($first->id, '52998224725');
        $this->set_cpf_raw($second->id, '529.982.247-25');

        // Interrompe o lote logo depois de processar a primeira conta.
        try {
            sync::process_all(false, function (): void {
                throw new \RuntimeException('interrompido');
            });
        } catch (\RuntimeException $e) {
            $this->assertSame('interrompido', $e->getMessage());
        }

        // O grupo inteiro foi apagado junto, já na primeira conta.
        $this->assertNull($this->get_cpf($first->id));
        $this->assertNull($this->get_cpf($second->id));
    }

    public function test_batch_reports_every_member_of_a_cleared_group(): void {
        $first = $this->create_plain_user();
        $second = $this->create_plain_user();
        $this->set_cpf_raw($first->id, '52998224725');
        $this->set_cpf_raw($second->id, '52998224725');

        $executed = [];
        sync::process_all(false, function (int $userid, string $status) use (&$executed): void {
            $executed[$userid] = $status;
        });

        $this->assertSame(sync::STATUS_CLEARED_DUPLICATE, $executed[$first->id]);
        $this->assertSame(sync::STATUS_CLEARED_DUPLICATE, $executed[$second->id]);
    }

    public function test_group_is_not_cleared_if_one_member_changed_meanwhile(): void {
        global $DB;
        $first = $this->create_plain_user(['idnumber' => '52998224725']);
        $second = $this->create_plain_user();
        $this->set_cpf_raw($first->id, '52998224725');
        $this->set_cpf_raw($second->id, '52998224725');
        $records = array_values($DB->get_records('user_info_data', ['fieldid' => $this->field->id], 'userid'));
        // A segunda conta corrigiu o CPF depois da leitura.
        $DB->set_field('user_info_data', 'data', '11144477735', ['id' => $records[1]->id]);

        $this->assertFalse(sync::clear_group($records, $this->field, 'duplicate'));

        // Nada do grupo foi apagado: nem a primeira conta.
        $this->assertSame('52998224725', $this->get_cpf($first->id));
        $this->assertSame('52998224725', $this->get_idnumber($first->id));
        $this->assertSame('11144477735', $this->get_cpf($second->id));
    }

    public function test_idnumber_is_not_written_from_a_cpf_that_changed_meanwhile(): void {
        global $DB;
        $user = $this->create_plain_user(['idnumber' => '11144477735']);
        $this->set_cpf_raw($user->id, '52998224725');
        $stale = $DB->get_record('user_info_data', ['userid' => $user->id, 'fieldid' => $this->field->id]);
        $DB->set_field('user_info_data', 'data', '11144477735', ['id' => $stale->id]);

        sync::set_idnumber((int) $user->id, '52998224725', $stale, $this->field);

        $this->assertSame('11144477735', $this->get_idnumber($user->id));
    }

    public function test_idnumber_is_not_cleared_if_a_cpf_was_typed_meanwhile(): void {
        $user = $this->create_plain_user(['idnumber' => '52998224725']);
        $this->set_cpf_raw($user->id, '52998224725');

        // A leitura não tinha CPF (null), mas agora há.
        sync::set_idnumber((int) $user->id, '', null, $this->field);

        $this->assertSame('52998224725', $this->get_idnumber($user->id));
    }

    public function test_observers_run_after_the_callers_transaction(): void {
        $observers = \core\event\manager::get_all_observers();
        foreach (['\\core\\event\\user_created', '\\core\\event\\user_updated', '\\core\\event\\user_loggedin'] as $event) {
            $ours = array_filter($observers[$event] ?? [], fn($o) => str_starts_with($o->callable, '\\local_cpf\\'));
            $this->assertCount(1, $ours, $event);
            $this->assertFalse(reset($ours)->internal, $event);
        }
    }

    public function test_late_clear_does_not_touch_a_cpf_typed_after_the_group_was_cleared(): void {
        global $DB;
        $first = $this->create_plain_user();
        $second = $this->create_plain_user();
        $this->set_cpf_raw($first->id, '52998224725');
        $this->set_cpf_raw($second->id, '52998224725');
        // Leitura feita por uma execução que vai atrasar.
        $stale = array_values($DB->get_records('user_info_data', ['fieldid' => $this->field->id], 'userid'));

        // Outra execução apaga o grupo; depois, a segunda conta digita um CPF novo (linha nova)
        // e o espelho é preenchido.
        $this->assertTrue(sync::clear_group($stale, $this->field, 'duplicate'));
        $this->set_cpf_raw($second->id, '11144477735');
        $DB->set_field('user', 'idnumber', '11144477735', ['id' => $second->id]);

        // A execução atrasada chega com a leitura antiga.
        $this->assertFalse(sync::clear_group($stale, $this->field, 'duplicate'));

        $this->assertSame('11144477735', $this->get_cpf($second->id));
        $this->assertSame('11144477735', $this->get_idnumber($second->id));
    }

    public function test_idnumber_is_kept_when_the_account_has_a_cpf_again(): void {
        global $DB;
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '529.982.247');
        $old = $DB->get_record('user_info_data', ['userid' => $user->id, 'fieldid' => $this->field->id]);
        // A mesma conta: o valor antigo some e um CPF válido entra numa linha nova.
        $this->set_cpf_raw($user->id, '52998224725');
        $DB->set_field('user', 'idnumber', '52998224725', ['id' => $user->id]);

        $this->assertFalse(sync::clear_group([$old], $this->field, 'invalid'));

        $this->assertSame('52998224725', $this->get_cpf($user->id));
        $this->assertSame('52998224725', $this->get_idnumber($user->id));
    }

    public function test_unconfirmed_account_is_synced(): void {
        // Decisão do responsável: outra plataforma precisa achar a pessoa pelo idnumber
        // logo depois do cadastro, antes de ela confirmar o e-mail.
        $user = $this->create_plain_user(['confirmed' => 0]);
        $this->set_cpf_raw($user->id, '52998224725');

        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($user->id));

        $this->assertSame('52998224725', $this->get_idnumber($user->id));
    }

    public function test_expired_unconfirmed_account_frees_cpf(): void {
        // A tarefa do núcleo "Apagar usuários não confirmados" apaga a conta vencida,
        // os dados do perfil (o CPF) e limpa o idnumber; o CPF fica livre para a pessoa certa.
        global $CFG, $DB;

        $old = $this->create_plain_user(['confirmed' => 0]);
        $this->set_cpf_raw($old->id, '52998224725');
        sync::process_user($old->id);
        $DB->set_field('user', 'timecreated', time() - 8 * DAYSECS, ['id' => $old->id]);

        $CFG->deleteunconfirmed = 168;
        $task = new \core\task\delete_unconfirmed_users_task();
        ob_start();
        $task->execute();
        ob_end_clean();

        $this->assertTrue((bool) $DB->get_field('user', 'deleted', ['id' => $old->id]));
        $this->assertSame('', $this->get_idnumber($old->id));
        $this->assertNull($this->get_cpf($old->id));

        $new = $this->create_plain_user();
        $this->set_cpf_raw($new->id, '52998224725');
        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($new->id));
        $this->assertSame('52998224725', $this->get_idnumber($new->id));
    }

    public function test_brcpf_clearing_repeated_cpfs_also_clears_idnumber(): void {
        // Quem usa a limpeza de repetidos do brcpf (página ou comando) não deixa
        // o idnumber para trás: o evento "usuário atualizado" aciona o espelho.
        $a = $this->create_plain_user();
        $b = $this->create_plain_user();
        $this->set_cpf_raw($a->id, '52998224725');
        sync::process_user($a->id);
        $this->set_cpf_raw($b->id, '529.982.247-25');

        $this->assertSame(2, \profilefield_brcpf\duplicates::clear((int) $this->field->id));

        $this->assertNull($this->get_cpf($a->id));
        $this->assertNull($this->get_cpf($b->id));
        $this->assertSame('', $this->get_idnumber($a->id));
        $this->assertSame('', $this->get_idnumber($b->id));
    }
}
