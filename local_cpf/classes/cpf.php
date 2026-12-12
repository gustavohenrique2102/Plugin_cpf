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
 * Validação e formatação de CPF (somente a conta dos dígitos verificadores).
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cpf {
    /**
     * Remove tudo que não for dígito.
     *
     * @param string|null $value
     * @return string
     */
    public static function digits(?string $value): string {
        return preg_replace('/\D/', '', (string) $value);
    }

    /**
     * Verifica se o CPF é válido.
     *
     * Mesma regra do campo brcpf: tira tudo que não é número e exige
     * exatamente 11 dígitos com os dígitos verificadores corretos.
     * Assim a sincronização nunca discorda do formulário.
     *
     * @param string|null $value
     * @return bool
     */
    public static function is_valid(?string $value): bool {
        $digits = self::digits($value);
        if (strlen($digits) !== 11 || preg_match('/^(\d)\1{10}$/', $digits)) {
            return false;
        }
        foreach ([9, 10] as $position) {
            $sum = 0;
            for ($i = 0; $i < $position; $i++) {
                $sum += (int) $digits[$i] * ($position + 1 - $i);
            }
            $check = ($sum * 10) % 11 % 10;
            if ($check !== (int) $digits[$position]) {
                return false;
            }
        }
        return true;
    }

    /**
     * Mascara o CPF para exibição: só os 6 dígitos do meio (***.982.247-**).
     *
     * Valor que não tem 11 dígitos aparece só como a quantidade de dígitos.
     *
     * @param string|null $value
     * @return string
     */
    public static function mask(?string $value): string {
        $digits = self::digits($value);
        if (strlen($digits) !== 11) {
            return '(' . strlen($digits) . ' dígitos)';
        }
        return '***.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-**';
    }

    /**
     * Formata um CPF como 000.000.000-00.
     *
     * @param string $value CPF com 11 dígitos (formatado ou não).
     * @return string
     */
    public static function format(string $value): string {
        $digits = self::digits($value);
        return substr($digits, 0, 3) . '.' . substr($digits, 3, 3) . '.' .
            substr($digits, 6, 3) . '-' . substr($digits, 9, 2);
    }
}
