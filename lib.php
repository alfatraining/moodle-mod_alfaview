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
 * Library of interface functions and constants.
 *
 * @package     mod_alfaview
 * @copyright   alfatraining Bildungszentrum GmbH
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Return if the plugin supports $feature.
 *
 * @param string $feature Constant representing the feature.
 * @return mixed True or a feature value if the feature is supported, null otherwise.
 */
function alfaview_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_COMMUNICATION;
        default:
            return null;
    }
}

/**
 * Whether the activity is branded.
 *
 * Moodle then shows the colored alfaview icon instead of tinting it with the activity purpose color.
 *
 * @return bool True if the activity is branded, false otherwise.
 */
function alfaview_is_branded(): bool {
    return true;
}

/**
 * Saves a new instance of the mod_alfaview into the database.
 *
 * Given an object containing all the necessary data, (defined by the form
 * in mod_form.php) this function will create a new instance and return the id
 * number of the instance.
 *
 * @param object $moduleinstance An object from the form.
 * @param mod_alfaview_mod_form $mform The form.
 * @return int The id of the newly inserted record.
 */
function alfaview_add_instance($moduleinstance, $mform = null) {
    global $DB;

    $moduleinstance->timecreated = time();
    $moduleinstance->type = ($moduleinstance->type ?? 'room') === 'meeting' ? 'meeting' : 'room';
    alfaview_clean_meeting_fields($moduleinstance);
    // The form has no guest_role field if the site doesn't allow guest access.
    if (!isset(alfaview_guest_role_choices()[$moduleinstance->guest_role ?? ''])) {
        $moduleinstance->guest_role = alfaview_default_guest_role();
    }
    if ($moduleinstance->type === 'meeting') {
        $moduleinstance->room_settings_id = alfaview_create_meeting($moduleinstance);
    } else {
        $moduleinstance->room_settings_id = alfaview_manage_room_settings($moduleinstance->room_id);
    }

    unset($moduleinstance->room_id);

    try {
        $moduleinstance->id = $DB->insert_record('alfaview', $moduleinstance);
    } catch (dml_exception $e) {
        if ($moduleinstance->type === 'meeting') {
            alfaview_cancel_meeting($moduleinstance->room_settings_id);
        }
        throw $e;
    }
    alfaview_set_events($moduleinstance);

    return $moduleinstance->id;
}

/**
 * Updates an instance of the mod_alfaview in the database.
 *
 * Given an object containing all the necessary data (defined in mod_form.php),
 * this function will update an existing instance with new data.
 *
 * @param object $moduleinstance An object from the form in mod_form.php.
 * @param mod_alfaview_mod_form $mform The form.
 * @return bool True if successful, false otherwise.
 */
function alfaview_update_instance($moduleinstance, $mform = null) {
    global $DB;

    $moduleinstance->timemodified = time();
    $moduleinstance->id = $moduleinstance->instance;
    $old = $DB->get_record('alfaview', ['id' => $moduleinstance->id], '*', MUST_EXIST);
    // The type can't change after creation.
    $moduleinstance->type = $old->type;
    alfaview_clean_meeting_fields($moduleinstance);
    if (!isset(alfaview_guest_role_choices()[$moduleinstance->guest_role ?? ''])) {
        unset($moduleinstance->guest_role);
    }
    if ($moduleinstance->type === 'meeting' && empty($old->room_settings_id)) {
        // Restored without a meeting, because its date had passed or alfaview refused it.
        $moduleinstance->room_settings_id = alfaview_create_meeting($moduleinstance);
    } else if ($moduleinstance->type === 'meeting') {
        // The form doesn't submit the times of a started meeting.
        foreach (['meeting_start', 'meeting_end', 'early_access'] as $field) {
            $moduleinstance->$field = $moduleinstance->$field ?? $old->$field;
        }
        $moduleinstance->room_settings_id = $old->room_settings_id;
        alfaview_update_meeting($old, $moduleinstance);
    } else {
        $moduleinstance->room_settings_id = alfaview_manage_room_settings($moduleinstance->room_id);
    }

    unset($moduleinstance->room_id);

    $DB->update_record('alfaview', $moduleinstance);
    alfaview_set_events($moduleinstance);

    if ($old->type === 'room' && $old->room_settings_id != $moduleinstance->room_settings_id) {
        alfaview_delete_unused_room_settings($old->room_settings_id);
    }

    return true;
}

/**
 * Removes an instance of the mod_alfaview from the database.
 *
 * @param int $id Id of the module instance.
 * @return bool True if successful, false on failure.
 */
function alfaview_delete_instance($id) {
    global $DB;

    $exists = $DB->get_record('alfaview', ['id' => $id]);
    if (!$exists) {
        return false;
    }

    $DB->delete_records('alfaview', ['id' => $id]);
    if ($exists->type === 'meeting') {
        alfaview_cancel_meeting($exists->room_settings_id);
    } else {
        alfaview_delete_unused_room_settings($exists->room_settings_id);
    }

    return true;
}

/**
 * Deletes room settings and their group links in alfaview once no activity uses them anymore.
 *
 * If none of the group links can be deleted, the room settings are kept: the links still work and are reused when the
 * room is selected again. If only some are deleted, the room settings are deleted anyway, because a moderator or
 * participant key without its link can't be used to join. Selecting the room again then creates new links.
 *
 * @param int $roomsettingsid The room settings ID.
 */
function alfaview_delete_unused_room_settings($roomsettingsid) {
    global $CFG, $DB;

    if (empty($roomsettingsid) || $DB->record_exists('alfaview', ['room_settings_id' => $roomsettingsid])) {
        return;
    }

    $settings = $DB->get_record('alfaview_room_settings', ['id' => $roomsettingsid]);
    if (!$settings) {
        return;
    }

    require_once($CFG->dirroot . '/mod/alfaview/classes/api.php');
    try {
        $api = new mod_alfaview_api();
        $accesskeys = array_filter([$settings->teacher_id, $settings->student_id, $settings->spectator_id, $settings->guest_id]);
        $complete = $api->delete_group_links($settings->room_id, $accesskeys);
    } catch (moodle_exception $e) {
        debugging('alfaview group links of room ' . $settings->room_id . ' were not deleted: ' . $e->getMessage());
        return;
    }

    if (!$complete) {
        debugging('Some alfaview group links of room ' . $settings->room_id . ' were not deleted.');
    }

    $DB->delete_records('alfaview_room_settings', ['id' => $roomsettingsid]);
}

/**
 * Manages room settings for alfaview.
 *
 * Creates or retrieves room settings including teacher and student IDs.
 *
 * @param string $roomid The room ID.
 * @return string The settings record ID.
 */
function alfaview_manage_room_settings($roomid) {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/mod/alfaview/classes/api.php');

    $settings = $DB->get_record('alfaview_room_settings', ['room_id' => $roomid]);

    if (empty($settings)) {
        $api = new mod_alfaview_api();
        $settings = new stdClass();
        $settings->room_id = $roomid;
        $settings->teacher_id = $api->create_teacher($roomid);
        $settings->student_id = $api->create_student($roomid);
        $id = $DB->insert_record('alfaview_room_settings', $settings);
    } else {
        $id = $settings->id;
    }

    return $id;
}

/**
 * The alfaview permission groups that guests can join with, keyed by the value of the guest_role setting.
 *
 * @return string[] Permission group names.
 */
function alfaview_guest_roles() {
    return ['spectator' => 'Spectator', 'guest' => 'Guest', 'participant' => 'Participant'];
}

/**
 * The choices for the guest_role setting of the plugin and of an activity.
 *
 * @return string[] Localised names, keyed by the setting value.
 */
function alfaview_guest_role_choices() {
    $choices = ['none' => get_string('guest_role_none', 'mod_alfaview')];
    foreach (array_keys(alfaview_guest_roles()) as $role) {
        $choices[$role] = get_string('guest_role_' . $role, 'mod_alfaview');
    }
    return $choices;
}

/**
 * The guest_role setting for new activities, from the plugin settings.
 *
 * @return string One of the keys of alfaview_guest_role_choices().
 */
function alfaview_default_guest_role() {
    $role = get_config('mod_alfaview', 'guest_role');
    return isset(alfaview_guest_role_choices()[$role]) ? $role : 'participant';
}

/**
 * Returns the access key that guests join a room with.
 *
 * Guests are the guest account and users who open the course through guest access without being enrolled. Their
 * permission group comes from the guest_role setting of the activity. Participants use the participant link of the
 * room. Spectators and guests get a group link of their own per room, which is created on the first join.
 *
 * @param stdClass $settings The room settings.
 * @param string $role The guest_role setting of the activity.
 * @return string|null The access key, or null if guests may not join.
 */
function alfaview_get_guest_access_key($settings, $role) {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/mod/alfaview/classes/api.php');

    if ($role === 'none') {
        return null;
    }
    if (!isset(alfaview_guest_roles()[$role]) || $role === 'participant') {
        return $settings->student_id;
    }

    $field = $role . '_id';
    if (!empty($settings->$field)) {
        return $settings->$field;
    }

    // Guests who join at the same time would otherwise each create a group link.
    $lock = \core\lock\lock_config::get_lock_factory('mod_alfaview')->get_lock('guestlink' . $settings->id, 10);
    if (!$lock) {
        throw new moodle_exception('join_link_create_error', 'mod_alfaview');
    }
    try {
        $accesskey = $DB->get_field('alfaview_room_settings', $field, ['id' => $settings->id], MUST_EXIST);
        if (empty($accesskey)) {
            $accesskey = (new mod_alfaview_api())->create_group_link($settings->room_id, alfaview_guest_roles()[$role]);
            $DB->set_field('alfaview_room_settings', $field, $accesskey, ['id' => $settings->id]);
        }
        return $accesskey;
    } finally {
        $lock->release();
    }
}

/**
 * Resets the meeting fields of activities that use an existing room.
 *
 * The form submits the hidden meeting fields of such activities as well.
 *
 * @param stdClass $instance The activity data.
 */
function alfaview_clean_meeting_fields($instance) {
    if ($instance->type === 'meeting') {
        $instance->waiting_room_note = trim($instance->waiting_room_note ?? '');
        return;
    }
    foreach (['meeting_start', 'meeting_end', 'early_access', 'waiting_room', 'subrooms', 'subroom_grouping'] as $field) {
        $instance->$field = 0;
    }
    $instance->waiting_room_note = null;
}

/**
 * Returns the names of the subrooms a meeting gets: one per group of the course or of a grouping.
 *
 * @param stdClass $instance The activity.
 * @return string[] The subroom names.
 */
function alfaview_subroom_names($instance) {
    if (empty($instance->subrooms)) {
        return [];
    }
    $context = context_course::instance($instance->course);
    $names = [];
    foreach (groups_get_all_groups($instance->course, 0, $instance->subroom_grouping, 'g.id, g.name') as $group) {
        $names[] = format_string($group->name, true, ['context' => $context, 'escape' => false]);
    }
    return array_values(array_unique($names));
}

/**
 * Creates the alfaview meeting of an activity and room settings with the access keys of its group links.
 *
 * @param stdClass $instance The activity.
 * @return int The room settings ID.
 */
function alfaview_create_meeting($instance) {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/mod/alfaview/classes/api.php');

    $api = new mod_alfaview_api();
    $meetingid = $api->create_meeting(
        $instance->name,
        $instance->meeting_start,
        $instance->meeting_end,
        core_date::get_user_timezone(),
        $instance->early_access,
        !empty($instance->waiting_room),
        $instance->waiting_room_note ?? '',
        alfaview_subroom_names($instance)
    );

    try {
        // Every meeting gets group links for these permission groups.
        $accesskeys = $api->get_group_link_access_keys($meetingid);
        if (empty($accesskeys['Moderator']) || empty($accesskeys['Participant'])) {
            throw new moodle_exception('meeting_create_error', 'mod_alfaview');
        }
        return $DB->insert_record('alfaview_room_settings', [
            'room_id' => $meetingid,
            'teacher_id' => $accesskeys['Moderator'],
            'student_id' => $accesskeys['Participant'],
            'spectator_id' => $accesskeys['Spectator'] ?? null,
            'guest_id' => $accesskeys['Guest'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Nothing in Moodle would point to the meeting, so it would stay in alfaview for good.
        try {
            $api->cancel_meeting($meetingid);
        } catch (moodle_exception $cancelerror) {
            debugging('alfaview meeting ' . $meetingid . ' was not cancelled: ' . $cancelerror->debuginfo, DEBUG_DEVELOPER);
        }
        throw $e;
    }
}

/**
 * Applies changed settings of an activity to its alfaview meeting.
 *
 * alfaview refuses changes of title and times once a meeting has started. The form doesn't allow changing the times
 * then, and a new title only stays in Moodle.
 *
 * @param stdClass $old The activity before the change.
 * @param stdClass $new The changed activity.
 */
function alfaview_update_meeting($old, $new) {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/mod/alfaview/classes/api.php');

    $meetingid = $DB->get_field('alfaview_room_settings', 'room_id', ['id' => $old->room_settings_id], MUST_EXIST);
    $api = new mod_alfaview_api();

    $changed = $old->name !== $new->name || $old->meeting_start != $new->meeting_start
        || $old->meeting_end != $new->meeting_end || $old->early_access != $new->early_access;
    if ($changed && $old->meeting_start > time()) {
        $api->update_meeting($meetingid, $new->name, $new->meeting_start, $new->meeting_end, $new->early_access);
    }

    // An ended meeting needs neither a waiting room nor subrooms anymore.
    if ($new->meeting_end <= time()) {
        return;
    }
    // Subrooms follow the groups, which may have changed even if the settings didn't.
    $roomchanged = $old->waiting_room != $new->waiting_room || ($old->waiting_room_note ?? '') !== $new->waiting_room_note
        || $old->subrooms != $new->subrooms || $old->subroom_grouping != $new->subroom_grouping;
    if (!$roomchanged && empty($new->subrooms)) {
        return;
    }
    // The meeting itself is unchanged, so a failure here doesn't block saving the other settings of the activity.
    try {
        $api->update_meeting_room(
            $meetingid,
            !empty($new->waiting_room),
            $new->waiting_room_note,
            alfaview_subroom_names($new)
        );
    } catch (moodle_exception $e) {
        debugging('alfaview meeting room ' . $meetingid . ' was not updated: ' . $e->debuginfo, DEBUG_DEVELOPER);
        \core\notification::warning(get_string('meeting_room_update_warning', 'mod_alfaview'));
    }
}

/**
 * Deletes the alfaview meeting of a deleted activity and its room settings.
 *
 * alfaview deletes meetings through the cancellation endpoint.
 *
 * @param int $roomsettingsid The room settings ID.
 */
function alfaview_cancel_meeting($roomsettingsid) {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/mod/alfaview/classes/api.php');

    $settings = $DB->get_record('alfaview_room_settings', ['id' => $roomsettingsid]);
    if (!$settings) {
        return;
    }
    try {
        (new mod_alfaview_api())->cancel_meeting($settings->room_id);
    } catch (moodle_exception $e) {
        debugging('alfaview meeting ' . $settings->room_id . ' was not cancelled: ' . $e->getMessage());
    }
    $DB->delete_records('alfaview_room_settings', ['id' => $roomsettingsid]);
}

/**
 * Returns when a user can join a meeting.
 *
 * alfaview lets moderators in 30 minutes before the start and participants only in the early access period. Before
 * that alfaview refuses participants with a message about missing permissions, so the plugin checks this itself.
 *
 * @param stdClass $instance The activity.
 * @param bool $moderator Whether the user joins as moderator.
 * @return int The time from which the user can join.
 */
function alfaview_meeting_opens($instance, $moderator) {
    return $instance->meeting_start - ($moderator ? 30 : $instance->early_access) * MINSECS;
}

/**
 * Returns the date of a meeting for display, such as "Tuesday, 18 November 2026, 10:00 – 11:00".
 *
 * @param stdClass $instance The activity.
 * @return string The date.
 */
function alfaview_meeting_date($instance) {
    $sameday = userdate($instance->meeting_start, '%Y%m%d') === userdate($instance->meeting_end, '%Y%m%d');
    return get_string('meeting_date', 'mod_alfaview', [
        'start' => userdate($instance->meeting_start, get_string('strftimedaydatetime', 'langconfig')),
        'end' => userdate($instance->meeting_end, get_string($sameday ? 'strftimetime' : 'strftimedaydatetime', 'langconfig')),
    ]);
}

/**
 * Returns whether a user can join a meeting now.
 *
 * @param stdClass $instance The activity.
 * @param bool $moderator Whether the user joins as moderator.
 * @return string 'open', 'upcoming' (not yet) or 'ended'.
 */
function alfaview_meeting_status($instance, $moderator) {
    $now = time();
    if ($now >= $instance->meeting_end) {
        return 'ended';
    }
    return $now >= alfaview_meeting_opens($instance, $moderator) ? 'open' : 'upcoming';
}

/**
 * Creates, updates or deletes the calendar event of an activity's meeting.
 *
 * @param stdClass $instance The activity.
 */
function alfaview_set_events($instance) {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/calendar/lib.php');

    $eventid = $DB->get_field('event', 'id', ['modulename' => 'alfaview', 'instance' => $instance->id,
        'eventtype' => 'meeting_start']);
    if ($instance->type !== 'meeting' || empty($instance->meeting_start)) {
        if ($eventid) {
            calendar_event::load($eventid)->delete();
        }
        return;
    }

    $event = (object)[
        'name' => $instance->name,
        'description' => '',
        'format' => FORMAT_HTML,
        'courseid' => $instance->course,
        'groupid' => 0,
        'userid' => 0,
        'modulename' => 'alfaview',
        'instance' => $instance->id,
        'eventtype' => 'meeting_start',
        'type' => CALENDAR_EVENT_TYPE_ACTION,
        'timestart' => $instance->meeting_start,
        'timeduration' => $instance->meeting_end - $instance->meeting_start,
        'timesort' => $instance->meeting_start,
        'visible' => instance_is_visible('alfaview', $instance),
    ];
    if ($eventid) {
        calendar_event::load($eventid)->update($event, false);
    } else {
        calendar_event::create($event, false);
    }
}

/**
 * Rebuilds the calendar events of the alfaview activities of a course or of the whole site.
 *
 * @param int $courseid The course ID, or 0 for all courses.
 * @param int|stdClass $instance The activity or its ID, to rebuild only its events.
 * @param stdClass $cm The course module, unused.
 * @return bool Always true.
 */
function alfaview_refresh_events($courseid = 0, $instance = null, $cm = null) {
    global $DB;

    if ($instance) {
        if (!is_object($instance)) {
            $instance = $DB->get_record('alfaview', ['id' => $instance], '*', MUST_EXIST);
        }
        alfaview_set_events($instance);
        return true;
    }
    foreach ($DB->get_records('alfaview', $courseid ? ['course' => $courseid] : []) as $instance) {
        alfaview_set_events($instance);
    }
    return true;
}

/**
 * Returns the action of a meeting's calendar event for the timeline and the calendar: a link to the join page.
 *
 * @param calendar_event $event The calendar event.
 * @param \core_calendar\action_factory $factory The action factory.
 * @param int $userid The user, 0 for the current user.
 * @return \core_calendar\local\event\entities\action_interface|null The action, or null once the meeting has ended.
 */
function mod_alfaview_core_calendar_provide_event_action(
    calendar_event $event,
    \core_calendar\action_factory $factory,
    $userid = 0
) {
    global $DB, $USER;

    $userid = $userid ?: $USER->id;
    $cm = get_fast_modinfo($event->courseid, $userid)->instances['alfaview'][$event->instance] ?? null;
    $instance = $DB->get_record('alfaview', ['id' => $event->instance]);
    if (!$cm || !$cm->uservisible || !$instance || alfaview_meeting_status($instance, false) === 'ended') {
        return null;
    }

    $moderator = has_capability('mod/alfaview:moderate', context_module::instance($cm->id), $userid);
    return $factory->create_instance(
        get_string('join_action', 'mod_alfaview'),
        new moodle_url('/mod/alfaview/view.php', ['id' => $cm->id]),
        1,
        alfaview_meeting_status($instance, $moderator) === 'open'
    );
}
