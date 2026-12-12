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
     * Aceita só números ou o formato 000.000.000-00 (espaços nas pontas são ignorados).
     * Qualquer outro caractere torna o valor inválido.
     *
     * @param string|null $value
     * @return bool
     */
    public static function is_valid(?string $value): bool {
        $value = trim((string) $value);
        if (!preg_match('/^(\d{11}|\d{3}\.\d{3}\.\d{3}-\d{2})$/', $value)) {
            return false;
        }
        $digits = self::digits($value);
        if (preg_match('/^(\d)\1{10}$/', $digits)) {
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
