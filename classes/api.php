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
 * Handles API calls to the alfaview API.
 *
 * @package     mod_alfaview
 * @copyright   alfatraining Bildungszentrum GmbH
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use Alfaview\Client\Alfaview;
use Alfaview\Client\ApiException;
use Alfaview\Client\Model\APICredentials;
use Alfaview\Client\Model\AuthenticateGroupLinkRequestBody;
use Alfaview\Client\Model\CreateGroupLinksRequestBody;
use Alfaview\Client\Model\GroupLinkCreate;
use Alfaview\Client\Model\MeetingCancellation;
use Alfaview\Client\Model\MeetingCreate;
use Alfaview\Client\Model\MeetingUpdate;
use Alfaview\Client\Model\Room;
use Alfaview\Client\Model\RoomFeatures;
use Alfaview\Client\Model\RoomFeaturesEdit;
use Alfaview\Client\Model\RoomUpdate;
use Alfaview\Client\Model\SubroomEditListItem;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/alfaview/vendor/autoload.php');

/**
 * API wrapper class for alfaview video conferencing.
 *
 * Handles authentication and API calls to the alfaview platform including
 * room management, user creation, and join link generation.
 */
class mod_alfaview_api {
    /** @var Alfaview The alfaview API instance. */
    private $av;
    /** @var string The API client ID. */
    private $apiclientid;
    /** @var string The API authorization code. */
    private $apicode;
    /** @var string The API company ID. */
    private $apicompanyid;
    /** @var string The current access token. */
    private $accesstoken;

    /**
     * Constructor - initializes API configuration.
     */
    public function __construct() {
        $config = get_config('mod_alfaview');

        $this->apiclientid = $config->api_client_id;
        $this->apicode = $config->api_code;
        $this->apicompanyid = $config->api_company_id;

        $this->av = new Alfaview();
    }

    /**
     * Authenticates with the alfaview API.
     *
     * Obtains and stores an access token if not already authenticated.
     */
    public function authenticate() {
        if (!empty($this->accesstoken)) {
            return;
        }

        $credentials = new APICredentials();
        $credentials->setClientId($this->apiclientid);
        $credentials->setKey($this->apicode);
        $credentials->setCompanyId($this->apicompanyid);

        try {
            $response = $this->av->authenticationApi->authenticateAPIKey($credentials);
            $this->accesstoken = $response->getAccessToken();
            // The SDK sends this token with every following request.
            $this->av->setAccessToken($this->accesstoken);
        } catch (ApiException $e) {
            throw new moodle_exception('connection_status_error', 'mod_alfaview');
        }
    }

    /**
     * Creates a teacher user for a room.
     *
     * @param string $roomid The room ID.
     * @return string The user access key.
     */
    public function create_teacher($roomid) {
        return $this->create_user($roomid, true, true);
    }

    /**
     * Creates a student user for a room.
     *
     * @param string $roomid The room ID.
     * @return string The user access key.
     */
    public function create_student($roomid) {
        return $this->create_user($roomid);
    }

    /**
     * Creates a user for a room.
     *
     * @param string $roomid The room ID.
     * @param bool $vip Whether user is VIP.
     * @param bool $promote Whether to promote user.
     * @return string The user access key.
     */
    public function create_user($roomid, $vip = false, $promote = false) {
        return $this->create_group_link($roomid, $vip && $promote ? 'Moderator' : 'Participant', false);
    }

    /**
     * Creates a group link for a room with one of the account's permission groups.
     *
     * @param string $roomid The room ID.
     * @param string $permissiongroup The name of the permission group, e.g. Participant or Guest.
     * @param bool $required Whether to fail if the account has no such permission group. Otherwise the group link gets
     *                       alfaview's default permissions.
     * @return string The access key of the group link.
     */
    public function create_group_link($roomid, $permissiongroup, $required = true) {
        try {
            $this->authenticate();

            $grouplinkcreate = new GroupLinkCreate();
            $grouplinkcreate->setDescription("$permissiongroup created by Moodle for $roomid");
            $grouplinkcreate->setDialInAllowed(false);

            foreach ($this->av->permissionsApi->listPermissionGroups() as $group) {
                if ($group->getName() === $permissiongroup) {
                    $grouplinkcreate->setPermissionGroupId($group->getId());
                }
            }
            if ($required && $grouplinkcreate->getPermissionGroupId() === null) {
                throw new moodle_exception('user_create_error', 'mod_alfaview');
            }

            $grouplinks = new CreateGroupLinksRequestBody();
            $grouplinks->setCreate([$grouplinkcreate]);
            $response = $this->av->guestsApi->createGroupLink($roomid, $grouplinks);

            $grouplinkid = $response[0]->getId();
            $grouplink = $this->av->guestsApi->getGroupLink($grouplinkid);

            return $grouplink->getAccessKey();
        } catch (ApiException $e) {
            throw new moodle_exception('user_create_error', 'mod_alfaview');
        }
    }

    /**
     * Deletes the group links of a room that have one of the given access keys.
     *
     * The plugin only stores the access keys, so the group link IDs are looked up first.
     *
     * @param string $roomid The room ID.
     * @param string[] $accesskeys The access keys of the group links to delete.
     * @return bool True if all group links are gone, false if only some of them could be deleted.
     * @throws moodle_exception If none of the group links could be deleted.
     */
    public function delete_group_links($roomid, array $accesskeys) {
        $grouplinkids = [];
        try {
            $this->authenticate();
            $pagetoken = null;
            do {
                $reply = $this->av->guestsApi->listGroupLinksForRoom($roomid, $pagetoken);
                foreach ($reply->getData() as $grouplink) {
                    if (in_array($grouplink->getAccessKey(), $accesskeys, true)) {
                        $grouplinkids[] = $grouplink->getId();
                    }
                }
                $pagetoken = $reply->getNextPageToken();
            } while (!empty($pagetoken));
        } catch (ApiException $e) {
            // The room no longer exists in alfaview, so neither do its group links.
            if ($e->getCode() == 404) {
                return true;
            }
            throw new moodle_exception('group_link_delete_error', 'mod_alfaview');
        }

        $failed = 0;
        foreach ($grouplinkids as $grouplinkid) {
            try {
                $this->av->guestsApi->deleteGroupLink($grouplinkid, $roomid);
            } catch (ApiException $e) {
                if ($e->getCode() != 404) {
                    $failed++;
                }
            }
        }

        if ($failed > 0 && $failed == count($grouplinkids)) {
            throw new moodle_exception('group_link_delete_error', 'mod_alfaview');
        }

        return $failed == 0;
    }

    /**
     * Creates a join link for a user.
     *
     * @param string $userid The user ID.
     * @param string $displayname The display name.
     * @param string $roomid The room ID.
     * @param bool $webclient Whether to return the link for the web client instead of the app.
     * @return string The join link.
     */
    public function create_join_link($userid, $displayname, $roomid, $webclient = false) {
        // Contact the alfaview api as guest user.
        $guestcredentials = new AuthenticateGroupLinkRequestBody();
        $guestcredentials->setCompanyId($this->apicompanyid);
        $guestcredentials->setRoomId($roomid);
        $guestcredentials->setAccessKey($userid);
        $guestcredentials->setDisplayName($displayname);

        try {
            $response = $this->av->authenticationApi->authenticateGroupLink($guestcredentials);
            $joinlink = $webclient ? $response->getWebclientLaunchUrl() : $response->getClientLaunchUrl();
        } catch (ApiException $e) {
            throw new moodle_exception('join_link_create_error', 'mod_alfaview');
        }

        // The API returns no web client link if the group link is not (or no longer) valid.
        if (empty($joinlink)) {
            throw new moodle_exception('join_link_create_error', 'mod_alfaview');
        }

        return $joinlink;
    }

    /**
     * Checks whether a room blocks joining with the web client.
     *
     * Rooms set to "default" follow the account setting, which the API doesn't expose, so only an explicit block counts.
     *
     * @param string $roomid The room ID.
     * @return bool True if the web client is blocked for the room.
     */
    public function is_webclient_blocked($roomid) {
        try {
            $this->authenticate();
            $features = $this->av->roomsApi->getRoom($roomid)->getFeatures();
        } catch (ApiException $e) {
            throw new moodle_exception('room_get_error', 'mod_alfaview');
        }

        return $features !== null && $features->getBlockWebclient() === RoomFeatures::BLOCK_WEBCLIENT_ENABLED;
    }

    /**
     * Creates an alfaview meeting.
     *
     * @param string $title The meeting title.
     * @param int $start The start time.
     * @param int $end The end time.
     * @param string $timezone The time zone that alfaview shows the times in.
     * @param int $earlyaccess Minutes before the start in which participants can join.
     * @param bool $waitingroom Whether participants wait until a moderator admits them.
     * @param string $waitingroomnote The welcome note of the waiting room.
     * @param string[] $subroomnames The names of the subrooms.
     * @return string The meeting ID, which is also the ID of the meeting's room.
     */
    public function create_meeting(
        $title,
        $start,
        $end,
        $timezone,
        $earlyaccess,
        $waitingroom,
        $waitingroomnote,
        array $subroomnames
    ) {
        try {
            $this->authenticate();
            $meeting = new MeetingCreate();
            $meeting->setTitle($title);
            // Form values are strings, and the SDK sends them as such.
            $meeting->setStart(new DateTime('@' . (int)$start));
            $meeting->setEnd(new DateTime('@' . (int)$end));
            $meeting->setTimezone($timezone);
            $meeting->setEarlyAccessMinutes((int)$earlyaccess);
            $meeting->setWaitingRoomEnabled((bool)$waitingroom);
            if ($waitingroom && $waitingroomnote !== '') {
                $meeting->setWaitingRoomWelcomeNote($waitingroomnote);
            }
            if ($subroomnames) {
                $meeting->setSubroomDisplayNames($subroomnames);
            }
            $meeting->setRoomFeatures(new RoomFeaturesEdit());
            return $this->av->meetingsApi->createMeeting($meeting)->getId();
        } catch (ApiException $e) {
            throw new moodle_exception('meeting_create_error', 'mod_alfaview', '', null, $e->getMessage());
        }
    }

    /**
     * Changes the title and times of an alfaview meeting.
     *
     * alfaview refuses changes once the meeting has started.
     *
     * @param string $meetingid The meeting ID.
     * @param string $title The meeting title.
     * @param int $start The start time.
     * @param int $end The end time.
     * @param int $earlyaccess Minutes before the start in which participants can join.
     */
    public function update_meeting($meetingid, $title, $start, $end, $earlyaccess) {
        try {
            $this->authenticate();
            $meeting = new MeetingUpdate();
            $meeting->setTitle($title);
            $meeting->setStart(new DateTime('@' . (int)$start));
            $meeting->setEnd(new DateTime('@' . (int)$end));
            $meeting->setEarlyAccessMinutes((int)$earlyaccess);
            $this->av->meetingsApi->updateMeeting($meetingid, $meeting);
        } catch (ApiException $e) {
            throw new moodle_exception('meeting_update_error', 'mod_alfaview', '', null, $e->getMessage());
        }
    }

    /**
     * Sets the waiting room and the subrooms of a meeting's room.
     *
     * Meetings can't change these after creation, but their room can. The room belongs to the meeting alone, so this
     * affects no other room. Subrooms that already exist with a wanted name are kept, all others are deleted.
     *
     * @param string $meetingid The meeting ID.
     * @param bool $waitingroom Whether participants wait until a moderator admits them.
     * @param string $waitingroomnote The welcome note of the waiting room.
     * @param string[] $subroomnames The names of the subrooms.
     */
    public function update_meeting_room($meetingid, $waitingroom, $waitingroomnote, array $subroomnames) {
        try {
            $this->authenticate();
            $existing = [];
            foreach ($this->av->roomsApi->getRoom($meetingid)->getSubrooms() ?? [] as $subroom) {
                $existing[$subroom->getDisplayName()] = $subroom->getId();
            }
            $subrooms = [];
            foreach ($subroomnames as $name) {
                $subroom = new SubroomEditListItem();
                $subroom->setDisplayName($name);
                if (isset($existing[$name])) {
                    $subroom->setId($existing[$name]);
                }
                $subrooms[] = $subroom;
            }

            $room = new RoomUpdate();
            $room->setWaitingRoomEnabled((bool)$waitingroom);
            $room->setWaitingRoomWelcomeNote($waitingroom && $waitingroomnote !== '' ? $waitingroomnote : null);
            $room->setSubrooms($subrooms);
            $this->av->roomsApi->updateRoom($meetingid, $room);
        } catch (ApiException $e) {
            throw new moodle_exception('meeting_update_error', 'mod_alfaview', '', null, $e->getMessage());
        }
    }

    /**
     * Deletes an alfaview meeting through the cancellation endpoint, without notifying anyone.
     *
     * @param string $meetingid The meeting ID.
     */
    public function cancel_meeting($meetingid) {
        try {
            $this->authenticate();
            $cancellation = new MeetingCancellation();
            $cancellation->setSendNotification(false);
            $this->av->meetingsApi->cancelMeeting($meetingid, $cancellation);
        } catch (ApiException $e) {
            throw new moodle_exception('meeting_cancel_error', 'mod_alfaview', '', null, $e->getMessage());
        }
    }

    /**
     * Returns the access keys of a room's group links by the name of their permission group.
     *
     * Meetings get group links for Moderator, Participant, Guest and Spectator when they are created.
     *
     * @param string $roomid The room ID.
     * @return string[] Access keys, keyed by permission group name.
     */
    public function get_group_link_access_keys($roomid) {
        try {
            $this->authenticate();
            $groups = [];
            foreach ($this->av->permissionsApi->listPermissionGroups() as $group) {
                $groups[$group->getId()] = $group->getName();
            }
            $accesskeys = [];
            $pagetoken = null;
            do {
                $reply = $this->av->guestsApi->listGroupLinksForRoom($roomid, $pagetoken);
                foreach ($reply->getData() as $grouplink) {
                    $group = $groups[$grouplink->getPermissionGroupId()] ?? null;
                    if ($group !== null && !isset($accesskeys[$group])) {
                        $accesskeys[$group] = $grouplink->getAccessKey();
                    }
                }
                $pagetoken = $reply->getNextPageToken();
            } while (!empty($pagetoken));
            return $accesskeys;
        } catch (ApiException $e) {
            throw new moodle_exception('meeting_create_error', 'mod_alfaview', '', null, $e->getMessage());
        }
    }

    /**
     * Lists all available rooms.
     *
     * @return array Array of room objects.
     */
    public function list_rooms() {
        try {
            $this->authenticate();
            $roomlistreply = $this->av->roomsApi->listRooms([Room::TYPE_ROOM]);
            $nextpagetoken = $roomlistreply->getNextPageToken();
            $rooms = $roomlistreply->getData();

            while ($nextpagetoken != null) {
                $roomlistreply = $this->av->roomsApi->listRooms([Room::TYPE_ROOM], $nextpagetoken);

                $rooms = array_merge($rooms, $roomlistreply->getData());
                $nextpagetoken = $roomlistreply->getNextPageToken();
            }

            return $rooms;
        } catch (ApiException $e) {
            throw new moodle_exception('room_list_error', 'mod_alfaview');
        }

        return [];
    }
}
