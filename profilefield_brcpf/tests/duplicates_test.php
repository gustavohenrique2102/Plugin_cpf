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

namespace profilefield_brcpf;

/**
 * Tests for finding and clearing CPFs stored in more than one account.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(duplicates::class)]
final class duplicates_test extends \advanced_testcase {
    /** @var \stdClass CPF input field. */
    private \stdClass $field;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->field = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'brcpf', 'shortname' => 'cpf', 'name' => 'CPF', 'param1' => 1,
        ]);
    }

    /**
     * Creates a user with the given value stored in the field.
     *
     * @param string $value
     * @return int
     */
    private function user_with_cpf(string $value): int {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $DB->insert_record('user_info_data', (object) [
            'userid' => $user->id, 'fieldid' => $this->field->id, 'data' => $value, 'dataformat' => 0,
        ]);
        return (int) $user->id;
    }

    /**
     * Reads the stored value (null when there is none).
     *
     * @param int $userid
     * @return string|null
     */
    private function stored(int $userid): ?string {
        global $DB;
        $value = $DB->get_field('user_info_data', 'data', ['userid' => $userid, 'fieldid' => $this->field->id]);
        return $value === false ? null : $value;
    }

    public function test_find_groups_by_digits_and_ignores_unique_empty_and_deleted(): void {
        $a = $this->user_with_cpf('529.982.247-25');
        $b = $this->user_with_cpf('52998224725');
        $this->user_with_cpf('11144477735');
        $this->user_with_cpf('');
        $this->user_with_cpf('');
        $deleted = $this->user_with_cpf('11144477735');
        delete_user(\core_user::get_user($deleted));

        $groups = duplicates::find((int) $this->field->id);

        $this->assertSame(['52998224725'], array_map('strval', array_keys($groups)));
        $this->assertEqualsCanonicalizing([$a, $b], array_map(fn($r) => (int) $r->userid, $groups['52998224725']));
    }

    public function test_clear_removes_cpf_from_every_account_in_the_group_only(): void {
        $a = $this->user_with_cpf('529.982.247-25');
        $b = $this->user_with_cpf('52998224725');
        $c = $this->user_with_cpf('01234567890');
        $d = $this->user_with_cpf('012.345.678-90');
        $unique = $this->user_with_cpf('11144477735');
        $sink = $this->redirectEvents();

        $this->assertSame(4, duplicates::clear((int) $this->field->id));

        foreach ([$a, $b, $c, $d] as $userid) {
            $this->assertNull($this->stored($userid));
            $this->assertNotFalse(\core_user::get_user($userid), 'The account itself is kept.');
        }
        $this->assertSame('11144477735', $this->stored($unique));
        $updated = array_filter($sink->get_events(), fn($e) => $e instanceof \core\event\user_updated);
        $this->assertEqualsCanonicalizing([$a, $b, $c, $d], array_map(fn($e) => (int) $e->relateduserid, array_values($updated)));
        $this->assertSame([], duplicates::find((int) $this->field->id));
    }

    public function test_clear_without_duplicates_changes_nothing(): void {
        $user = $this->user_with_cpf('52998224725');

        $this->assertSame(0, duplicates::clear((int) $this->field->id));
        $this->assertSame('52998224725', $this->stored($user));
    }

    public function test_mask(): void {
        $this->assertSame('***.982.247-**', duplicates::mask('52998224725'));
        $this->assertSame('(9)', duplicates::mask('143890020'));
    }
}
