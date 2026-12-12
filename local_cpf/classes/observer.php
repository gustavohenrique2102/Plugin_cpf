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
 * Observadores de eventos de usuário.
 *
 * Nenhum erro aqui pode impedir o cadastro, a edição ou o login:
 * qualquer falha é só registrada para depuração.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Usuário criado (cadastro, administrador, CSV, web service).
     *
     * @param \core\event\user_created $event
     */
    public static function user_created(\core\event\user_created $event): void {
        self::process((int) $event->objectid);
    }

    /**
     * Perfil atualizado.
     *
     * @param \core\event\user_updated $event
     */
    public static function user_updated(\core\event\user_updated $event): void {
        self::process((int) $event->objectid);
    }

    /**
     * Login.
     *
     * @param \core\event\user_loggedin $event
     */
    public static function user_loggedin(\core\event\user_loggedin $event): void {
        self::process((int) $event->objectid);
    }

    /**
     * Processa o usuário sem deixar exceções escaparem.
     *
     * @param int $userid
     */
    private static function process(int $userid): void {
        if (!sync::is_enabled()) {
            return;
        }
        try {
            sync::process_user($userid);
        } catch (\Throwable $e) {
            debugging('local_cpf: ' . self::describe_error($e), DEBUG_DEVELOPER);
        }
    }

    /**
     * Descreve um erro sem a mensagem da exceção.
     *
     * Erros de banco do Moodle incluem os parâmetros da consulta na mensagem,
     * e esses parâmetros podem conter o CPF.
     *
     * @param \Throwable $e
     * @return string
     */
    public static function describe_error(\Throwable $e): string {
        $description = get_class($e);
        if ($e instanceof \moodle_exception) {
            $description .= ' (' . $e->errorcode . ')';
        }
        return $description . ' at ' . basename($e->getFile()) . ':' . $e->getLine();
    }
}
