# alfaview classroom for Moodle

Connect Moodle courses to alfaview video conference rooms. Participants join with one click, in the alfaview app or in
the browser, with their Moodle name.

alfaview classroom brings [alfaview](https://alfaview.com) video conferencing to Moodle. Teachers add an "alfaview
classroom" activity to a course and link it to a room of your alfaview account, or schedule a meeting with its own
room. Participants join with one click. They don't need an alfaview login: each time they join, the plugin creates a personal link with their Moodle
name.

## Features

- Rooms or meetings: an activity either uses an existing room of your alfaview account, or schedules an alfaview
  meeting with a start and end. Meetings get their own room, show up in the Moodle calendar and on the timeline, and
  can have a waiting room and one subroom per Moodle group. Participants can join from the start, or a few minutes
  earlier with early access. Moderators can join 30 minutes before the start.
- "Join in the alfaview app" opens the room in the alfaview app. "Join in the browser" opens it in the alfaview web
  client, unless the room blocks the web client.
- Moderators and participants: users with the capability `mod/alfaview:moderate` join as moderators. By default these
  are teachers, non-editing teachers, course creators and managers. Everyone else joins as a participant.
- Guests: teachers choose per activity whether users who open the course through guest access join as Spectator,
  Guest or Participant, or can't join at all. The default for new activities is set in the plugin settings, where it
  can also be locked. Users of the guest account enter their name before joining.
- Activity description and completion on view
- Course backup, restore, copy and import
- Works in any course format

## Requirements

- Moodle 4.5.8 or later and PHP 8.3 or later
- An alfaview plan with API access (the Free plan doesn't include it, see [pricing](https://alfaview.com/en/pricing)).
  The user who creates the API key needs permission to administrate users and rooms.
- The alfaview app on the participants' devices ([download](https://alfaview.com/en/download)), or a current version
  of Chrome, Edge, Firefox or Safari

## Setup

1. Install the plugin from the [Moodle Marketplace](https://marketplace.moodle.com/plugins/mod_alfaview) or with the
   zip of a [release](https://github.com/alfatraining/moodle-mod_alfaview/releases) (Site administration → Plugins →
   Install plugins). The package includes all required libraries. A clone of this repository doesn't: run
   `composer install` in `mod/alfaview` after cloning.
2. Create API credentials in the alfaview admin app under
   [Account Management](https://app.alfaview.com/#/settings/api-keys), or ask support@alfaview.com.
3. In Moodle, go to Site administration → Plugins → Activity modules → alfaview and enter the Client ID (Alias),
   API Key (Secret) and Company ID that alfaview shows when it creates the API key. After saving, the page shows
   whether the connection works.
4. Add an "alfaview classroom" activity to a course and select a room, or choose "Scheduled meeting" and set a date.
   Rooms are created in the [alfaview admin app](https://app.alfaview.com/).

## Good to know

- For each selected room, the plugin creates a moderator and a participant group link in alfaview, and a third one
  for guests if they join as Spectator or Guest. When no activity uses the room anymore, it deletes them again. This
  also removes anyone who is still in the room through these links.
- Meetings are created with the API key's user in your alfaview account. When an activity with a meeting is deleted,
  the meeting is deleted too. A course copy or restore creates a new meeting with the
  shifted dates, or none if the date has passed. Once a meeting has started, its times can't be changed anymore.
- Moodle 5.3 hides the guest login button by default (setting `guestloginbutton`, Moodle 4.5 shows it). Users who
  aren't logged in can only use the guest account when it's shown, and the course needs the guest access enrolment
  method.
- If you restore a course on another Moodle site and that site's alfaview account doesn't have the room, select a
  room in the activity settings.

## Privacy

When users join, their first and last name are sent to alfaview as their display name. Users of the guest account
enter a name instead, which Moodle keeps in their session only. The plugin stores no personal data in Moodle.

## Support

- Questions about alfaview: [support.alfaview.com](https://support.alfaview.com)
- Bugs and feature requests for the plugin: [GitHub issues](https://github.com/alfatraining/moodle-mod_alfaview/issues)
