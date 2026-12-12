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

namespace local_cpf\event;

/**
 * Evento: o CPF de um usuário foi apagado por ser inválido ou duplicado.
 *
 * Não guarda o CPF, só o motivo.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cpf_cleared extends \core\event\base {
    /**
     * Dados básicos do evento.
     */
    protected function init() {
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Nome do evento.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_cpf_cleared', 'local_cpf');
    }

    /**
     * Descrição para o log.
     *
     * @return string
     */
    public function get_description() {
        return "The CPF of the user with id '{$this->relateduserid}' was cleared. Reason: {$this->other['reason']}.";
    }

    /**
     * Confere os dados obrigatórios.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('relateduserid is required.');
        }
        if (!isset($this->other['reason'])) {
            throw new \coding_exception('other[reason] is required.');
        }
    }
}
