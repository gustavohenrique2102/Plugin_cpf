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
 * Converts an existing custom profile field between "Text input" and "CPF input".
 *
 * Only the field definition changes: the field keeps its id, shortname, name,
 * category and other settings, and the values users already typed are not
 * touched. The text settings are saved so the field can be switched back.
 *
 * @package   profilefield_brcpf
 * @copyright 2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class converter {
    /** @var array Text field settings used when there is no saved copy. */
    private const TEXT_DEFAULTS = ['param1' => 30, 'param2' => 2048, 'param3' => 0, 'param4' => '', 'param5' => ''];

    /** @var int Smallest maximum length that fits a CPF typed as 000.000.000-00. */
    private const MIN_TEXT_LENGTH = 14;

    /**
     * Lists the fields that can be converted to CPF input (text fields).
     *
     * @return array [fieldid => field record]
     */
    public static function convertible_fields(): array {
        global $DB;
        return $DB->get_records('user_info_field', ['datatype' => 'text'], 'sortorder, id');
    }

    /**
     * Lists the CPF input fields (the ones that can be switched back to text).
     *
     * @return array [fieldid => field record]
     */
    public static function cpf_fields(): array {
        global $DB;
        return $DB->get_records('user_info_field', ['datatype' => 'brcpf'], 'sortorder, id');
    }

    /**
     * Counts what is stored in a field, as the CPF input field will see it.
     *
     * Nothing is changed. Every account whose CPF is also stored for another
     * account is counted as duplicate (the form will not accept it for any of them).
     *
     * @param int $fieldid
     * @return array Keys total, empty, valid, invalid, duplicate.
     */
    public static function preview(int $fieldid): array {
        global $DB;
        self::get_field($fieldid);
        $counts = ['total' => 0, 'empty' => 0, 'valid' => 0, 'invalid' => 0, 'duplicate' => 0];
        $accounts = [];
        $sql = "SELECT d.userid, d.data
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE d.fieldid = :fieldid";
        $rs = $DB->get_recordset_sql($sql, ['fieldid' => $fieldid]);
        foreach ($rs as $record) {
            $counts['total']++;
            $digits = cpf::normalize($record->data);
            if (trim((string) $record->data) === '') {
                $counts['empty']++;
            } else if (!cpf::is_valid($digits)) {
                $counts['invalid']++;
            } else {
                $accounts[$digits] = ($accounts[$digits] ?? 0) + 1;
            }
        }
        $rs->close();
        foreach ($accounts as $number) {
            $counts[$number > 1 ? 'duplicate' : 'valid'] += $number;
        }
        return $counts;
    }

    /**
     * Converts a text field to CPF input, with CPF validation turned on.
     *
     * @param int $fieldid
     * @throws \moodle_exception If the field does not exist or is not a text field.
     */
    public static function to_brcpf(int $fieldid): void {
        $field = self::get_field($fieldid);
        if ($field->datatype !== 'text') {
            throw new \moodle_exception('converter_nottext', 'profilefield_brcpf', '', $field->datatype);
        }
        $backup = [];
        foreach (array_keys(self::TEXT_DEFAULTS) as $param) {
            $backup[$param] = $field->$param;
        }
        set_config('textbackup_' . $field->id, json_encode($backup), 'profilefield_brcpf');
        self::save($field, ['datatype' => 'brcpf', 'param1' => 1, 'param2' => null,
            'param3' => null, 'param4' => null, 'param5' => null]);
    }

    /**
     * Switches a CPF input field back to a text field.
     *
     * Restores the text settings saved by to_brcpf(), but never with a maximum
     * length below 14, which would cut off a CPF typed with dots and dash.
     *
     * @param int $fieldid
     * @throws \moodle_exception If the field does not exist or is not a CPF input field.
     */
    public static function to_text(int $fieldid): void {
        $field = self::get_field($fieldid);
        if ($field->datatype !== 'brcpf') {
            throw new \moodle_exception('converter_notbrcpf', 'profilefield_brcpf', '', $field->datatype);
        }
        $params = self::TEXT_DEFAULTS;
        $saved = get_config('profilefield_brcpf', 'textbackup_' . $field->id);
        if ($saved) {
            $params = array_merge($params, array_intersect_key((array) json_decode($saved, true), $params));
        }
        if ((int) $params['param2'] < self::MIN_TEXT_LENGTH) {
            $params['param2'] = self::MIN_TEXT_LENGTH;
        }
        self::save($field, ['datatype' => 'text'] + $params);
        unset_config('textbackup_' . $field->id, 'profilefield_brcpf');
    }

    /**
     * Loads a field or throws.
     *
     * @param int $fieldid
     * @return \stdClass
     */
    private static function get_field(int $fieldid): \stdClass {
        global $DB;
        $field = $DB->get_record('user_info_field', ['id' => $fieldid]);
        if (!$field) {
            throw new \moodle_exception('converter_nofield', 'profilefield_brcpf');
        }
        return $field;
    }

    /**
     * Saves the new definition, logs it and clears the profile field cache.
     *
     * @param \stdClass $field Current record.
     * @param array $changes Columns to change.
     */
    private static function save(\stdClass $field, array $changes): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/definelib.php');
        foreach ($changes as $column => $value) {
            $field->$column = $value;
        }
        $DB->update_record('user_info_field', $field);
        profile_purge_user_fields_cache();
        \core\event\user_info_field_updated::create_from_field($field)->trigger();
    }
}
