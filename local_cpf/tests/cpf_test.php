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
 * Testes da validação e formatação de CPF.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(cpf::class)]
final class cpf_test extends \basic_testcase {
    /**
     * CPFs válidos, em formatos diferentes.
     *
     * @return array
     */
    public static function valid_provider(): array {
        return [
            'só números' => ['52998224725', '52998224725'],
            'formatado' => ['529.982.247-25', '52998224725'],
            'com espaços nas pontas' => ['  529.982.247-25 ', '52998224725'],
            'dígito verificador zero' => ['111.444.777-35', '11144477735'],
            'começa com zero' => ['012.345.678-90', '01234567890'],
            'outro separador (igual ao brcpf, que tira tudo que não é número)' => ['529/982/247-25', '52998224725'],
        ];
    }

    /**
     * CPFs inválidos.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        return [
            'vazio' => [''],
            'faltando os 2 últimos dígitos' => ['529.982.247'],
            'dígito verificador errado' => ['529.982.247-26'],
            'todos iguais' => ['111.111.111-11'],
            'zeros' => ['000.000.000-00'],
            'com letra' => ['529.982.247-2a'],
            'dígitos a mais' => ['529982247251'],
            'só letras' => ['abc'],
            'dez dígitos' => ['5299822472'],
            '191 (não pode virar 00000000191)' => ['191'],
        ];
    }

    /**
     * CPF válido é aceito e normalizado para só números.
     *
     * @param string $input
     * @param string $digits
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('valid_provider')]
    public function test_valid_cpf_is_accepted_and_normalized(string $input, string $digits): void {
        $this->assertTrue(cpf::is_valid($input));
        $this->assertSame($digits, cpf::digits($input));
    }

    /**
     * CPF inválido é rejeitado.
     *
     * @param string $input
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_provider')]
    public function test_invalid_cpf_is_rejected(string $input): void {
        $this->assertFalse(cpf::is_valid($input));
    }

    public function test_mask_hides_first_and_last_digits(): void {
        // Padrão usado pelo governo para publicar CPF: só os 6 dígitos do meio.
        $this->assertSame('***.982.247-**', cpf::mask('529.982.247-25'));
        $this->assertSame('***.982.247-**', cpf::mask('52998224725'));
    }

    public function test_mask_of_incomplete_value_shows_only_the_number_of_digits(): void {
        $this->assertSame('(9 dígitos)', cpf::mask('143.890.026'));
        $this->assertSame('(0 dígitos)', cpf::mask('abc'));
    }

    /**
     * Gera um CPF válido diferente para cada número (para os testes).
     *
     * @param int $seed
     * @return string
     */
    public static function valid_cpf_for(int $seed): string {
        $digits = str_pad((string) (100000000 + $seed * 7919), 9, '0', STR_PAD_LEFT);
        foreach ([9, 10] as $position) {
            $sum = 0;
            for ($i = 0; $i < $position; $i++) {
                $sum += (int) $digits[$i] * ($position + 1 - $i);
            }
            $digits .= (string) (($sum * 10) % 11 % 10);
        }
        return $digits;
    }

    public function test_generated_cpfs_are_valid(): void {
        $this->assertTrue(cpf::is_valid(self::valid_cpf_for(3)));
        $this->assertNotSame(self::valid_cpf_for(3), self::valid_cpf_for(4));
    }

    public function test_format_applies_mask(): void {
        $this->assertSame('529.982.247-25', cpf::format('52998224725'));
        $this->assertSame('529.982.247-25', cpf::format('529.982.247-25'));
    }
}
