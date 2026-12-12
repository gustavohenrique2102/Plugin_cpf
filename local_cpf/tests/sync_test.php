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
        $this->field = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text',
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
     * @param array $record
     * @return \stdClass
     */
    private function create_plain_user(array $record = []): \stdClass {
        return $this->getDataGenerator()->create_user($record);
    }

    public function test_valid_cpf_fills_idnumber_and_formats_field(): void {
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '52998224725');

        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($user->id));

        $this->assertSame('52998224725', $this->get_idnumber($user->id));
        $this->assertSame('529.982.247-25', $this->get_cpf($user->id));
    }

    public function test_invalid_cpf_clears_field_and_keeps_idnumber(): void {
        $user = $this->create_plain_user(['idnumber' => '11144477735']);
        $this->set_cpf_raw($user->id, '529.982.247');

        $this->assertSame(sync::STATUS_CLEARED_INVALID, sync::process_user($user->id));

        $this->assertNull($this->get_cpf($user->id));
        $this->assertSame('11144477735', $this->get_idnumber($user->id));
    }

    public function test_cleared_cpf_forces_profile_update(): void {
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '000.000.000-00');

        sync::process_user($user->id);

        $this->assertFalse(profile_has_required_custom_fields_set($user->id));
    }

    public function test_empty_cpf_changes_nothing(): void {
        $user = $this->create_plain_user(['idnumber' => 'ABC']);

        $this->assertSame(sync::STATUS_EMPTY, sync::process_user($user->id));

        $this->assertSame('ABC', $this->get_idnumber($user->id));
    }

    public function test_already_synced_user_is_unchanged(): void {
        $user = $this->create_plain_user(['idnumber' => '52998224725']);
        $this->set_cpf_raw($user->id, '529.982.247-25');

        $this->assertSame(sync::STATUS_UNCHANGED, sync::process_user($user->id));
    }

    public function test_cpf_already_used_by_other_user_is_cleared(): void {
        $this->create_plain_user(['idnumber' => '52998224725']);
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '52998224725');

        $this->assertSame(sync::STATUS_CLEARED_DUPLICATE, sync::process_user($user->id));

        $this->assertNull($this->get_cpf($user->id));
        $this->assertSame('', $this->get_idnumber($user->id));
    }

    public function test_synced_owner_keeps_cpf_when_other_user_types_same_cpf(): void {
        $owner = $this->create_plain_user(['idnumber' => '11144477735']);
        $this->set_cpf_raw($owner->id, '111.444.777-35');
        $other = $this->create_plain_user();
        $this->set_cpf_raw($other->id, '11144477735');

        $this->assertSame(sync::STATUS_UNCHANGED, sync::process_user($owner->id));
        $this->assertSame(sync::STATUS_CLEARED_DUPLICATE, sync::process_user($other->id));

        $this->assertSame('111.444.777-35', $this->get_cpf($owner->id));
        $this->assertNull($this->get_cpf($other->id));
    }

    public function test_first_user_wins_when_nobody_is_synced_yet(): void {
        $first = $this->create_plain_user();
        $second = $this->create_plain_user();
        $this->set_cpf_raw($first->id, '11144477735');
        $this->set_cpf_raw($second->id, '111.444.777-35');

        $counts = sync::process_all();

        $this->assertSame([sync::STATUS_SYNCED => 1, sync::STATUS_CLEARED_DUPLICATE => 1], $counts);
        $this->assertSame('11144477735', $this->get_idnumber($first->id));
        $this->assertNull($this->get_cpf($second->id));
    }

    public function test_dry_run_predicts_duplicates_like_execution(): void {
        $first = $this->create_plain_user();
        $second = $this->create_plain_user();
        $this->set_cpf_raw($first->id, '11144477735');
        $this->set_cpf_raw($second->id, '111.444.777-35');

        $counts = sync::process_all(true);

        $this->assertSame([sync::STATUS_SYNCED => 1, sync::STATUS_CLEARED_DUPLICATE => 1], $counts);
        $this->assertSame('', $this->get_idnumber($first->id));
        $this->assertSame('111.444.777-35', $this->get_cpf($second->id));
    }

    public function test_short_maxlength_blocks_sync(): void {
        global $DB;
        $DB->set_field('user_info_field', 'param2', 11, ['id' => $this->field->id]);
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '529.982.247');

        $this->assertSame(sync::STATUS_MISCONFIGURED, sync::process_user($user->id));

        $this->assertSame('529.982.247', $this->get_cpf($user->id));
    }

    public function test_non_text_field_blocks_sync(): void {
        global $DB;
        $DB->set_field('user_info_field', 'datatype', 'menu', ['id' => $this->field->id]);
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '123');

        $this->assertSame(sync::STATUS_MISCONFIGURED, sync::process_user($user->id));
        $this->assertSame([sync::STATUS_MISCONFIGURED => 1], sync::process_all());
        $this->assertSame('123', $this->get_cpf($user->id));
    }

    public function test_cleared_cpf_is_logged_with_reason_and_without_cpf(): void {
        $this->create_plain_user(['idnumber' => '52998224725']);
        $invalid = $this->create_plain_user();
        $duplicate = $this->create_plain_user();
        $this->set_cpf_raw($invalid->id, '529.982.247');
        $this->set_cpf_raw($duplicate->id, '52998224725');
        $sink = $this->redirectEvents();

        sync::process_user($invalid->id);
        sync::process_user($duplicate->id);
        sync::process_user($invalid->id, true);

        $events = array_values(array_filter($sink->get_events(),
            fn($e) => $e instanceof \local_cpf\event\cpf_cleared));
        $this->assertCount(2, $events);
        $this->assertSame($invalid->id, (int) $events[0]->relateduserid);
        $this->assertSame('invalid', $events[0]->other['reason']);
        $this->assertSame('duplicate', $events[1]->other['reason']);
        $this->assertStringNotContainsString('529', json_encode($events[0]->get_data()));
        $this->assertStringNotContainsString('529', $events[0]->get_description());
    }

    public function test_cpf_of_deleted_user_is_not_a_duplicate(): void {
        $old = $this->create_plain_user(['idnumber' => '52998224725']);
        delete_user($old);
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '52998224725');

        $this->assertSame(sync::STATUS_SYNCED, sync::process_user($user->id));
    }

    public function test_dry_run_changes_nothing(): void {
        $user = $this->create_plain_user();
        $this->set_cpf_raw($user->id, '529.982.247');

        $this->assertSame(sync::STATUS_CLEARED_INVALID, sync::process_user($user->id, true));

        $this->assertSame('529.982.247', $this->get_cpf($user->id));
    }

    public function test_missing_profile_field_is_reported(): void {
        $user = $this->create_plain_user();
        set_config('fieldshortname', 'naoexiste', 'local_cpf');

        $this->assertSame(sync::STATUS_NO_FIELD, sync::process_user($user->id));
    }

    public function test_configured_shortname_is_used(): void {
        $field = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text', 'shortname' => 'CPF', 'name' => 'CPF maiúsculo',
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
        $this->assertSame('529.982.247-25', $USER->profile['cpf']);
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
        $invalid = $this->create_plain_user();
        $this->set_cpf_raw($valid->id, '52998224725');
        $this->set_cpf_raw($invalid->id, '123');

        $task = new task\sync_users();
        ob_start();
        $task->execute();
        ob_end_clean();

        $this->assertSame('52998224725', $this->get_idnumber($valid->id));
        $this->assertNull($this->get_cpf($invalid->id));
    }
}
