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

namespace local_cpf\task;

use local_cpf\sync;

/**
 * Tarefa agendada: confere o CPF de todos os usuários.
 *
 * @package    local_cpf
 * @copyright  2026 Escola Superior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_users extends \core\task\scheduled_task {
    /**
     * Nome da tarefa.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_sync_users', 'local_cpf');
    }

    /**
     * Executa a tarefa.
     */
    public function execute(): void {
        if (!sync::is_enabled()) {
            mtrace('local_cpf: sincronização automática desligada.');
            return;
        }
        $counts = sync::process_all();
        foreach ($counts as $status => $count) {
            mtrace("local_cpf: {$status} = {$count}");
        }
    }
}
