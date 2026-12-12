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
 * Finds and clears CPFs stored in more than one account.
 *
 * While a CPF is repeated, the form refuses it for every one of these accounts
 * ("CPF already exists"), so none of them can save the profile, and there is no
 * way to know automatically who owns it. Clearing removes the stored CPF from all
 * of them (the accounts are kept); each person types the CPF again and the form
 * accepts it only for the first one.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class duplicates {
    /**
     * Groups of accounts (not deleted) that store the same CPF in the field.
     *
     * Values are compared by their digits, so "529.982.247-25" and "52998224725"
     * are the same CPF. Empty values are ignored.
     *
     * @param int $fieldid
     * @return array [digits => [record with id, userid, data, username, firstname, lastname...]]
     */
    public static function find(int $fieldid): array {
        global $DB;
        $names = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $sql = "SELECT d.id, d.userid, d.data, u.username, {$names}
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid
              ORDER BY d.userid";
        $groups = [];
        $rs = $DB->get_recordset_sql($sql, ['fieldid' => $fieldid]);
        foreach ($rs as $record) {
            $digits = cpf::normalize($record->data);
            if ($digits !== '') {
                $groups[$digits][] = $record;
            }
        }
        $rs->close();
        return array_filter($groups, fn($records) => count($records) > 1);
    }

    /**
     * Clears the CPF from every account that shares it with another account.
     *
     * A value is deleted only if it is still the one that was found, so a CPF
     * corrected in the meantime is kept. A "user updated" event is triggered for
     * each account, so other plugins (such as one that copies the CPF elsewhere)
     * can follow.
     *
     * @param int $fieldid
     * @return int Number of accounts whose CPF was cleared.
     */
    public static function clear(int $fieldid): int {
        global $DB;
        $cleared = [];
        $transaction = $DB->start_delegated_transaction();
        foreach (self::find($fieldid) as $records) {
            foreach ($records as $record) {
                $select = 'id = :id AND ' . $DB->sql_compare_text('data', 255) . ' = ' . $DB->sql_compare_text(':data', 255);
                if ($DB->record_exists_select('user_info_data', $select, ['id' => $record->id, 'data' => $record->data])) {
                    $DB->delete_records_select('user_info_data', $select, ['id' => $record->id, 'data' => $record->data]);
                    $cleared[] = (int) $record->userid;
                }
            }
        }
        $transaction->allow_commit();
        foreach ($cleared as $userid) {
            \core\event\user_updated::create_from_userid($userid)->trigger();
        }
        return count($cleared);
    }

    /**
     * Hides most of a CPF: 52998224725 becomes ***.982.247-**.
     *
     * @param string $digits
     * @return string
     */
    public static function mask(string $digits): string {
        if (strlen($digits) !== 11) {
            return '(' . strlen($digits) . ')';
        }
        return '***.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-**';
    }
}
