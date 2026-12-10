<?php
// This file is part of the alfaview plugin for Moodle - http://moodle.org/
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
 * The main mod_alfaview configuration form.
 *
 * @package     mod_alfaview
 * @copyright   alfatraining Bildungszentrum GmbH
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');
require_once($CFG->dirroot . '/mod/alfaview/lib.php');

/**
 * Module instance settings form.
 *
 * @package    mod_alfaview
 * @copyright  alfatraining Bildungszentrum GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_alfaview_mod_form extends moodleform_mod {
    /** @var bool Whether listing the rooms failed, for example because of missing or wrong API credentials. */
    protected $connectionfailed = false;

    /**
     * Defines forms elements
     */
    public function definition() {
        global $DB;

        $mform = $this->_form;

        // Adding the "general" fieldset, where all the common settings are showed.
        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements();

        // An existing alfaview room, or a meeting that the plugin creates with its own room. Fixed after creation.
        $editing = !empty($this->_instance);
        $type = $editing ? $this->current->type : 'room';
        $mform->addElement('select', 'type', get_string('type', 'mod_alfaview'), [
            'room' => get_string('type_room', 'mod_alfaview'),
            'meeting' => get_string('type_meeting', 'mod_alfaview'),
        ]);
        $mform->addHelpButton('type', 'type', 'mod_alfaview');
        if ($editing) {
            // A hard-frozen element isn't in the page, so hideIf() can't depend on it. Editing therefore only adds the
            // elements of the activity's own type.
            $mform->hardFreeze('type');
        }
        if (!$editing || $type === 'room') {
            $this->room_elements($editing);
        }
        if (!$editing || $type === 'meeting') {
            $this->meeting_elements($editing);
        }

        // Role of guests in alfaview. Without the guest access enrolment method nobody can be a guest.
        if (enrol_is_enabled('guest')) {
            $mform->addElement('header', 'guests', get_string('guests', 'mod_alfaview'));
            $mform->addElement('select', 'guest_role', get_string('guest_role', 'mod_alfaview'), alfaview_guest_role_choices());
            $mform->addHelpButton('guest_role', 'guest_role', 'mod_alfaview');
            $mform->setDefault('guest_role', alfaview_default_guest_role());
            $guestaccess = $DB->record_exists('enrol', ['courseid' => $this->get_course()->id, 'enrol' => 'guest',
                'status' => ENROL_INSTANCE_ENABLED]);
            if (!$guestaccess) {
                $mform->addElement('static', 'guest_access_off', '', get_string('guest_access_off', 'mod_alfaview'));
            }
        }

        // Add standard elements.
        $this->standard_coursemodule_elements();

        // Add standard buttons.
        $this->add_action_buttons();
    }

    /**
     * Adds the room selector, shown only for the type room.
     *
     * Lists the rooms through the API, so a form for a meeting doesn't call it when it is edited.
     *
     * @param bool $editing Whether an existing room activity is edited.
     */
    protected function room_elements($editing) {
        global $CFG, $DB, $OUTPUT;
        require_once($CFG->dirroot . '/mod/alfaview/classes/api.php');

        $mform = $this->_form;
        try {
            $rooms = (new mod_alfaview_api())->list_rooms();
        } catch (moodle_exception $e) {
            // Show a notice instead of an error page. validation() keeps the activity from being saved.
            $this->connectionfailed = true;
            $rooms = [];
            if (has_capability('moodle/site:config', context_system::instance())) {
                $settingsurl = new moodle_url('/admin/settings.php', ['section' => 'modsettingalfaview']);
                $message = get_string('connection_failed_admin', 'mod_alfaview', $settingsurl->out());
            } else {
                $message = get_string('connection_failed', 'mod_alfaview');
            }
            $mform->addElement('html', $OUTPUT->notification($message, \core\output\notification::NOTIFY_ERROR, false));
        }
        $roomid = null;
        if ($editing && !empty($this->current->room_settings_id)) {
            $roomid = $DB->get_field('alfaview_room_settings', 'room_id', ['id' => $this->current->room_settings_id]);
        }

        // Add alfaview room id to autocomplete options.
        $options = [];
        foreach ($rooms as $room) {
            $options[$room->getId()] = $room->getDisplayName();
        }
        asort($options);
        // Without a selected room the browser would select the first one. The autocomplete adds another empty option
        // for clearing the selection, so only add this one if there is nothing to clear.
        if (empty($roomid)) {
            $options = ['' => ''] + $options;
        }
        $autocompleteopts = ['placeholder' => get_string('room_select', 'mod_alfaview')];
        $roomselector = $mform->addElement(
            'autocomplete',
            'room_id',
            get_string('room_id', 'mod_alfaview'),
            $options,
            $autocompleteopts
        );
        // Required only for rooms, see validation().
        $mform->addElement('static', 'add_room_help', '', get_string('room_select_help', 'mod_alfaview'));
        if (!$editing) {
            $mform->hideIf('room_id', 'type', 'eq', 'meeting');
            $mform->hideIf('add_room_help', 'type', 'eq', 'meeting');
        }

        if ($roomid) {
            $roomselector->setSelected($roomid);
        }
    }

    /**
     * Adds the settings of a meeting, shown only for the type meeting.
     *
     * @param bool $editing Whether an existing meeting activity is edited.
     */
    protected function meeting_elements($editing) {
        // In the general section, because Moodle can't hide a whole section with hideIf().
        $mform = $this->_form;
        $start = (int)ceil(time() / HOURSECS) * HOURSECS;
        $mform->addElement('date_time_selector', 'meeting_start', get_string('meeting_start', 'mod_alfaview'));
        $mform->setDefault('meeting_start', $start);
        $mform->addElement('date_time_selector', 'meeting_end', get_string('meeting_end', 'mod_alfaview'));
        $mform->setDefault('meeting_end', $start + HOURSECS);

        $earlyaccess = [0 => get_string('none')];
        foreach ([5, 10, 15, 30] as $minutes) {
            $earlyaccess[$minutes] = get_string('numminutes', 'moodle', $minutes);
        }
        $mform->addElement('select', 'early_access', get_string('early_access', 'mod_alfaview'), $earlyaccess);
        $mform->addHelpButton('early_access', 'early_access', 'mod_alfaview');

        // Once a meeting has started, alfaview refuses new times.
        if ($editing && !empty($this->current->room_settings_id) && $this->current->meeting_start <= time()) {
            $mform->hardFreeze(['meeting_start', 'meeting_end', 'early_access']);
            $mform->addElement('static', 'meeting_started', '', get_string('meeting_started', 'mod_alfaview'));
        }

        $mform->addElement(
            'advcheckbox',
            'waiting_room',
            get_string('waiting_room', 'mod_alfaview'),
            get_string('waiting_room_label', 'mod_alfaview')
        );
        $mform->addHelpButton('waiting_room', 'waiting_room', 'mod_alfaview');
        $mform->addElement(
            'textarea',
            'waiting_room_note',
            get_string('waiting_room_note', 'mod_alfaview'),
            ['rows' => 3, 'cols' => 60]
        );
        $mform->setType('waiting_room_note', PARAM_TEXT);
        $mform->hideIf('waiting_room_note', 'waiting_room');

        $mform->addElement(
            'advcheckbox',
            'subrooms',
            get_string('subrooms', 'mod_alfaview'),
            get_string('subrooms_label', 'mod_alfaview')
        );
        $mform->addHelpButton('subrooms', 'subrooms', 'mod_alfaview');
        $groupings = [0 => get_string('subroom_grouping_all', 'mod_alfaview')];
        foreach (groups_get_all_groupings($this->get_course()->id) as $grouping) {
            $groupings[$grouping->id] = format_string($grouping->name);
        }
        $mform->addElement('select', 'subroom_grouping', get_string('subroom_grouping', 'mod_alfaview'), $groupings);
        $mform->hideIf('subroom_grouping', 'subrooms');

        if ($editing) {
            return;
        }
        foreach (
            ['meeting_start', 'meeting_end', 'early_access', 'waiting_room', 'waiting_room_note', 'subrooms',
                'subroom_grouping'] as $element
        ) {
            $mform->hideIf($element, 'type', 'neq', 'meeting');
        }
    }

    /**
     * Checks the room, or the times of a meeting.
     *
     * @param array $data The submitted data.
     * @param array $files The submitted files.
     * @return string[] Errors, keyed by element name.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $editing = !empty($this->_instance);
        $type = $editing ? $this->current->type : ($data['type'] ?? 'room');
        if ($this->connectionfailed) {
            // Rooms and meetings both need the API. The error goes to an element that is shown for the type.
            $errors[$type === 'meeting' ? 'type' : 'room_id'] = get_string('connection_failed', 'mod_alfaview');
            return $errors;
        }
        if ($type !== 'meeting') {
            if (empty($data['room_id'])) {
                $errors['room_id'] = get_string('required');
            }
            return $errors;
        }

        // The times of a started meeting are frozen and not submitted.
        $start = $data['meeting_start'] ?? $this->current->meeting_start;
        $end = $data['meeting_end'] ?? $this->current->meeting_end;
        if ($end <= $start) {
            $errors['meeting_end'] = get_string('meeting_end_before_start', 'mod_alfaview');
        }
        // A new meeting is created if there is none yet, for example after a restore.
        $newmeeting = !$editing || empty($this->current->room_settings_id);
        $timeschanged = $newmeeting || $start != $this->current->meeting_start || $end != $this->current->meeting_end;
        if ($timeschanged && $end <= time() && !isset($errors['meeting_end'])) {
            $errors['meeting_end'] = get_string('meeting_end_past', 'mod_alfaview');
        }
        return $errors;
    }

    /**
     * Locks the role of guests if the admin locked it in the plugin settings.
     *
     * Works like moodleform_mod::apply_admin_locked_flags(), which reads the config of 'alfaview' instead of
     * 'mod_alfaview': new activities always get the locked value, existing ones only stay editable if they have another
     * value already.
     */
    public function definition_after_data() {
        global $OUTPUT;
        parent::definition_after_data();

        $mform = $this->_form;
        if (!$mform->elementExists('guest_role') || !get_config('mod_alfaview', 'guest_role_locked')) {
            return;
        }
        $default = alfaview_default_guest_role();
        if (!empty($this->_cm) && isset($this->current->guest_role) && $this->current->guest_role !== $default) {
            return;
        }
        $element = $mform->getElement('guest_role');
        $mform->setConstant('guest_role', $default);
        $lockedicon = $OUTPUT->pix_icon('t/locked', get_string('locked', 'admin'));
        $element->setLabel($element->getLabel() . html_writer::tag('span', $lockedicon, ['class' => 'action-icon']));
        // Not hardFreeze: the frozen value has to be submitted.
        $element->freeze();
    }
}
