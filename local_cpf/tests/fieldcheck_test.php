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
 * Testes da conferência da configuração do campo CPF.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(fieldcheck::class)]
final class fieldcheck_test extends \advanced_testcase {
    /**
     * Cria o campo CPF com as opções informadas.
     *
     * @param array $options
     */
    private function create_field(array $options): void {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $this->resetAfterTest();
        set_config('field_lock_idnumber', 'locked', 'auth_manual');
        set_config('field_lock_idnumber', 'locked', 'auth_email');
        $this->getDataGenerator()->create_custom_profile_field(array_merge([
            'datatype' => 'brcpf', 'shortname' => 'cpf', 'name' => 'CPF',
            'required' => 1, 'locked' => 0, 'visible' => PROFILE_VISIBLE_PRIVATE, 'signup' => 1,
        ], $options));
    }

    public function test_well_configured_field_has_no_problems(): void {
        $this->create_field([]);

        $this->assertSame([], fieldcheck::problems());
    }

    public function test_optional_locked_or_hidden_field_is_reported(): void {
        $this->create_field(['required' => 0, 'locked' => 1, 'visible' => PROFILE_VISIBLE_NONE]);

        $this->assertEqualsCanonicalizing(['required', 'locked', 'visible'], array_keys(fieldcheck::problems()));
    }

    public function test_field_visible_to_everyone_is_reported(): void {
        $this->create_field(['visible' => PROFILE_VISIBLE_ALL]);

        $this->assertSame(['public'], array_keys(fieldcheck::problems()));
        $this->assertFalse(fieldcheck::blocks_sync());
    }

    public function test_field_not_of_type_cpf_is_reported_and_blocks_sync(): void {
        $this->create_field(['datatype' => 'text']);

        $this->assertArrayHasKey('datatype', fieldcheck::problems());
        $this->assertTrue(fieldcheck::blocks_sync());
    }

    public function test_field_with_cpf_validation_off_is_reported_and_blocks_sync(): void {
        $this->create_field(['param1' => 0]);

        $this->assertSame(['novalidation'], array_keys(fieldcheck::problems()));
        $this->assertTrue(fieldcheck::blocks_sync());
    }

    public function test_field_with_cpf_validation_on_does_not_block(): void {
        $this->create_field(['param1' => 1]);

        $this->assertFalse(fieldcheck::blocks_sync());
    }

    public function test_field_missing_from_signup_is_reported(): void {
        $this->create_field(['signup' => 0]);

        $this->assertSame(['signup'], array_keys(fieldcheck::problems()));
        $this->assertFalse(fieldcheck::blocks_sync());
    }

    public function test_second_cpf_input_field_is_reported(): void {
        $this->create_field([]);
        $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'brcpf', 'shortname' => 'cpf2', 'name' => 'Outro CPF',
        ]);

        $this->assertSame(['multiplefields'], array_keys(fieldcheck::problems()));
    }

    public function test_enabled_login_method_without_idnumber_lock_is_reported(): void {
        $this->create_field([]);
        set_config('auth', 'email');
        set_config('field_lock_idnumber', 'unlocked', 'auth_manual');
        set_config('field_lock_idnumber', 'locked', 'auth_email');

        $problems = fieldcheck::problems();

        $this->assertSame(['idnumberunlocked'], array_keys($problems));
        $this->assertStringContainsString('manual', $problems['idnumberunlocked']);
        $this->assertStringNotContainsString('email', $problems['idnumberunlocked']);
        $this->assertFalse(fieldcheck::blocks_sync());
    }

    public function test_disabled_login_method_is_not_checked(): void {
        $this->create_field([]);
        set_config('auth', '');
        set_config('field_lock_idnumber', 'unlocked', 'auth_email');

        $this->assertSame([], fieldcheck::problems());
    }

    public function test_missing_field_is_reported(): void {
        $this->resetAfterTest();

        $this->assertSame(['nofield'], array_keys(fieldcheck::problems()));
    }
}
