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
 * CPF normalization and validation, shared by the profile field and the converter.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cpf {
    /**
     * Strips all non-digit characters.
     *
     * @param string|null $cpf Raw CPF value.
     * @return string Digits-only string, or empty string for null input.
     */
    public static function normalize(?string $cpf): string {
        if ($cpf === null) {
            return '';
        }
        return preg_replace('/[^0-9]/', '', $cpf);
    }

    /**
     * Validates a digits-only CPF by checking its two verification digits.
     *
     * @param string $cpf Digits-only CPF.
     * @return bool True if mathematically valid.
     */
    public static function is_valid(string $cpf): bool {
        // Exactly 11 digits. Do not pad with leading zeros: an incomplete value
        // such as "191" would become "00000000191", which is a valid CPF.
        if (!preg_match('/^\d{11}$/', $cpf)) {
            return false;
        }

        // Reject sequences of identical digits (e.g. 000.000.000-00).
        if (preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($c = 0; $c < $t; $c++) {
                $sum += (int)$cpf[$c] * (($t + 1) - $c);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int)$cpf[$c] !== $digit) {
                return false;
            }
        }

        return true;
    }
}
