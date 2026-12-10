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
 * Plugin strings are defined here.
 *
 * @package     mod_alfaview
 * @category    string
 * @copyright   alfatraining Bildungszentrum GmbH
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alfaview:addinstance'] = 'Add alfaview classroom';
$string['alfaview:moderate'] = 'Join alfaview classrooms as moderator';
$string['alfaview:view'] = 'alfaview classroom';
$string['api_client_id'] = 'Client ID (Alias)';
$string['api_client_id_desc'] = 'The "Client ID (Alias)" shown when the API key was created in alfaview.';
$string['api_code'] = 'API Key (Secret)';
$string['api_code_desc'] = 'The "API Key (Secret)" shown when the API key was created in alfaview. alfaview shows it only once.';
$string['api_company_id'] = 'Company ID';
$string['api_company_id_desc'] = 'The "Company ID" shown when the API key was created in alfaview.';
$string['api_description'] = 'API information is available in the alfaview admin app, under <a href="https://app.alfaview.com/#/settings/api-keys" target="_blank">Account Management</a>.';
$string['connection_failed'] = 'alfaview can\'t be reached. Please ask your Moodle administrator to check the API credentials of the alfaview plugin.';
$string['connection_failed_admin'] = 'alfaview can\'t be reached with the API credentials of the plugin. Check them in the <a href="{$a}">alfaview plugin settings</a>, which show whether the connection works.';
$string['connection_status_error'] = 'Connection failed, please check that you entered the correct values and that the user who created the API key has permissions to administrate user and rooms.';
$string['connection_status_ok'] = 'Connection successful.';
$string['early_access'] = 'Early access';
$string['early_access_help'] = 'How long before the start participants can join. Moderators can always join 30 minutes before the start.';
$string['group_link_delete_error'] = 'Deleting the alfaview group links of the room failed.';
$string['guest_access_off'] = 'Guest access is off in this course, so this only applies once it\'s enabled.';
$string['guest_display_name'] = '{$a} (guest)';
$string['guest_join_not_allowed'] = 'Guests can\'t join this classroom. Log in with your account to join.';
$string['guest_name'] = 'Your name';
$string['guest_name_help'] = 'Shown to the others in the classroom.';
$string['guest_name_missing'] = 'Please enter your name to join.';
$string['guest_role'] = 'Role of guests';
$string['guest_role_desc'] = 'The role of guests for new activities. Teachers can change it per activity unless it\'s locked. Guests are the guest account and users who aren\'t enrolled in a course but open it through guest access.';
$string['guest_role_guest'] = 'Guest';
$string['guest_role_help'] = 'The alfaview permission group of users who open the course as guests: the guest account and users who aren\'t enrolled in the course but open it through guest access. Moderators always join as moderators.';
$string['guest_role_none'] = 'Not allowed to join';
$string['guest_role_participant'] = 'Participant';
$string['guest_role_spectator'] = 'Spectator';
$string['guests'] = 'Guests';
$string['join_action'] = 'Join';
$string['join_button_label'] = 'Join in the alfaview app';
$string['join_help_download'] = '<strong>First time? Install the alfaview app first:</strong> <a href="https://alfaview.com/en/download" target="_blank">download it</a> for Windows, macOS, Linux, iOS or Android.';
$string['join_help_support'] = 'Need help? Visit the <a href="https://support.alfaview.com" target="_blank">alfaview support center</a>.';
$string['join_help_webclient'] = 'Can\'t install the app? Join in your browser instead.';
$string['join_link_create_error'] = 'Join link creation for room/user failed.';
$string['join_webclient_button_label'] = 'Join in the browser';
$string['meeting_cancel_error'] = 'Cancelling the alfaview meeting failed.';
$string['meeting_create_error'] = 'Creating the alfaview meeting failed.';
$string['meeting_date'] = '{$a->start} – {$a->end}';
$string['meeting_date_label'] = 'Date:';
$string['meeting_end'] = 'End';
$string['meeting_end_before_start'] = 'The end must be after the start.';
$string['meeting_end_past'] = 'The end must be in the future.';
$string['meeting_ended'] = 'This meeting has ended.';
$string['meeting_missing'] = 'This classroom has no alfaview meeting yet. A teacher needs to set a date in the activity settings.';
$string['meeting_opens'] = 'You can join from {$a}.';
$string['meeting_room_update_warning'] = 'The settings were saved, but the waiting room and subrooms of the alfaview meeting couldn\'t be updated. Save the settings again later.';
$string['meeting_start'] = 'Start';
$string['meeting_started'] = 'The meeting has started, so its times can\'t be changed anymore.';
$string['meeting_update_error'] = 'Changing the alfaview meeting failed.';
$string['missingidandcmid'] = 'No alfaview classroom was specified.';
$string['modulename'] = 'alfaview classroom';
$string['modulename_help'] = 'Conduct reliable, high quality online classes with the alfaview video conferencing technology.';
$string['modulenameplural'] = 'alfaview classrooms';
$string['nonewmodules'] = 'There are no alfaview classrooms in this course.';
$string['pluginadministration'] = 'Manage alfaview';
$string['pluginname'] = 'alfaview';
$string['privacy:metadata:alfaview'] = 'In order to join an alfaview classroom, a participant needs to provide a display name. alfaview uses the first and last name property of a Moodle user and concatenates them into a single string. Users of the guest account enter a name instead. This string is passed on to the meeting room server and vaporizes one hour after leaving the meeting room.';
$string['privacy:metadata:alfaview:display_name'] = 'The display name of a participant inside an alfaview classroom';
$string['room_get_error'] = 'Loading the alfaview room failed.';
$string['room_id'] = 'Select a room';
$string['room_list_error'] = 'Listing alfaview rooms failed.';
$string['room_missing'] = 'This classroom is not linked to an alfaview room. A teacher needs to select a room in the activity settings.';
$string['room_select'] = 'Search a room';
$string['room_select_help'] = 'Go to <a href="https://app.alfaview.com/" target="_blank">your alfaview account</a> to create more rooms.';
$string['settings'] = 'Configuration';
$string['settings_desc'] = 'Configure alfaview';
$string['subroom_grouping'] = 'Groups of';
$string['subroom_grouping_all'] = 'All groups of the course';
$string['subrooms'] = 'Subrooms';
$string['subrooms_help'] = 'The alfaview meeting contains a subroom for each Moodle group, named after the group. Participants enter the subrooms themselves. Changes to the groups are applied when the activity is saved.';
$string['subrooms_label'] = 'One subroom per group';
$string['type'] = 'Type';
$string['type_help'] = 'An existing room of your alfaview account can be used at any time and by several activities. A meeting has a date and its own room, which the plugin creates in your alfaview account. The type can\'t be changed later.';
$string['type_meeting'] = 'Scheduled meeting';
$string['type_room'] = 'Existing alfaview room';
$string['user_create_error'] = 'alfaview group link creation for room failed.';
$string['waiting_room'] = 'Waiting room';
$string['waiting_room_help'] = 'Participants and guests wait until a moderator admits them. Moderators join directly.';
$string['waiting_room_label'] = 'Participants wait until a moderator admits them';
$string['waiting_room_note'] = 'Welcome note';
$string['webclient_blocked'] = 'Joining in the browser is disabled for this classroom. Please use the alfaview app.';
