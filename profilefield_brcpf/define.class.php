<?php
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
 * CPF profile field definition class.
 *
 * @package   profilefield_brcpf
 * @copyright  2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * CPF profile field — administration form definition (shown in the field-settings page).
 *
 * @package   profilefield_brcpf
 * @copyright  2026 Thiago Serrao
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class profile_define_brcpf extends profile_define_base {
    /** Id of the block that asks whether to convert an existing field or create a new one. */
    public const CHOICE_ID = 'profilefield_brcpf_newfield_choice';

    /** @var HTML_QuickForm_html|null The choice block. */
    protected $choice = null;

    /**
     * Builds the field-settings form.
     *
     * A new CPF input field starts with a choice between two buttons: convert an
     * existing field (which opens the conversion page) or create a new field
     * (which shows the rest of the form). Creating a second field when the CPF is
     * already stored in a text field would keep it in two places.
     *
     * @param MoodleQuickForm $form The form object.
     */
    public function define_form(&$form) {
        $this->choice = $form->addElement('html', self::choice_html());
        parent::define_form($form);
    }

    /**
     * Shows the choice only when a new field is being created.
     *
     * @param MoodleQuickForm $mform The form object.
     */
    public function define_after_data(&$mform) {
        global $PAGE;
        parent::define_after_data($mform);
        if (!empty($mform->getElementValue('id'))) {
            $this->choice->setText('');
            return;
        }
        // Without JavaScript the buttons still work and the form stays visible.
        $PAGE->requires->js_call_amd('profilefield_brcpf/new_field_choice', 'init', [self::CHOICE_ID]);
    }

    /**
     * HTML of the choice block.
     *
     * @return string
     */
    public static function choice_html(): string {
        $convert = html_writer::link(
            new moodle_url('/user/profile/field/brcpf/convert.php'),
            get_string('newfield_convertbutton', 'profilefield_brcpf'),
            ['class' => 'btn btn-primary me-2 mb-2']
        );
        $create = html_writer::tag('button', get_string('newfield_createbutton', 'profilefield_brcpf'), [
            'type' => 'button', 'class' => 'btn btn-secondary mb-2', 'data-action' => 'profilefield_brcpf-create',
        ]);
        return html_writer::div(
            html_writer::tag('p', html_writer::tag('strong', get_string('newfield_question', 'profilefield_brcpf'))) .
            html_writer::div($convert . $create) .
            html_writer::tag('p', get_string('newfield_hint', 'profilefield_brcpf'), ['class' => 'text-muted mb-0']),
            'mb-3',
            ['id' => self::CHOICE_ID]
        );
    }

    /**
     * Adds the default-value input to the field-settings form.
     *
     * @param MoodleQuickForm $form The form object.
     */
    public function define_form_specific($form) {
        $form->addElement('text', 'defaultdata', get_string('profiledefaultdata', 'admin'));
        $form->setType('defaultdata', PARAM_TEXT);

        $form->addElement('selectyesno', 'param1', get_string('requirevalidation', 'profilefield_brcpf'));
        $form->setDefault('param1', 1);
        $form->setType('param1', PARAM_BOOL);
    }
}
