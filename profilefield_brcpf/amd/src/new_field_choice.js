// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * New CPF input field: choose between converting an existing field and creating a new one.
 *
 * The rest of the form (and the Save button of the dialogue) stays hidden until
 * "Create a new field" is clicked.
 *
 * @module     profilefield_brcpf/new_field_choice
 * @copyright  2026 Thiago Serrao
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Sets up the choice block.
 *
 * @param {string} choiceId Id of the choice block.
 */
export const init = (choiceId) => {
    const choice = document.getElementById(choiceId);
    const form = choice ? choice.closest('form') : null;
    if (!form) {
        return;
    }
    const dialogue = form.closest('.modal-content');
    const hidden = [...form.querySelectorAll(':scope > fieldset, :scope > .collapsible-actions')];
    if (dialogue) {
        hidden.push(...dialogue.querySelectorAll('.modal-footer [data-action="save"]'));
    }
    hidden.forEach((element) => element.classList.add('d-none'));

    choice.querySelector('[data-action="profilefield_brcpf-create"]').addEventListener('click', () => {
        hidden.forEach((element) => element.classList.remove('d-none'));
        choice.classList.add('d-none');
        const first = form.querySelector('input[name="shortname"]');
        if (first) {
            first.focus();
        }
    });
};
