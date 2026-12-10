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

$string['alfaview:addinstance'] = 'alfaview Klassenraum hinzufügen';
$string['alfaview:moderate'] = 'alfaview Klassenräume als Moderator betreten';
$string['alfaview:view'] = 'alfaview Klassenraum';
$string['api_client_id'] = 'Client ID (Alias)';
$string['api_client_id_desc'] = 'Die „Client ID (Alias)“, die alfaview beim Anlegen des API-Schlüssels anzeigt.';
$string['api_code'] = 'API Key (Secret)';
$string['api_code_desc'] = 'Der „API Key (Secret)“, den alfaview beim Anlegen des API-Schlüssels anzeigt. alfaview zeigt ihn nur einmal an.';
$string['api_company_id'] = 'Company ID';
$string['api_company_id_desc'] = 'Die „Company ID“, die alfaview beim Anlegen des API-Schlüssels anzeigt.';
$string['api_description'] = 'API-Informationen finden Sie in der Administrationsoberfläche unter <a href="https://app.alfaview.com/#/settings/api-keys" target="_blank">Kontoverwaltung</a>.';
$string['connection_failed'] = 'alfaview ist nicht erreichbar. Bitten Sie die Moodle-Administration, die API-Zugangsdaten des alfaview Plugins zu prüfen.';
$string['connection_failed_admin'] = 'alfaview ist mit den API-Zugangsdaten des Plugins nicht erreichbar. Prüfen Sie diese in den <a href="{$a}">Einstellungen des alfaview Plugins</a>, die anzeigen, ob die Verbindung funktioniert.';
$string['connection_status_error'] = 'Verbindung fehlgeschlagen. Überprüfen Sie, ob Sie die richtigen Werte eingegeben haben und ob der Benutzer, der den API-Schlüssel erstellt hat, über Berechtigungen zum Verwalten von Benutzern und Räumen verfügt.';
$string['connection_status_ok'] = 'Verbindung erfolgreich.';
$string['early_access'] = 'Früher Zutritt';
$string['early_access_help'] = 'Wie lange vor dem Beginn Teilnehmende den Raum betreten können. Moderatoren können immer 30 Minuten vor dem Beginn betreten.';
$string['group_link_delete_error'] = 'Das Löschen der alfaview-Gruppenlinks des Raums ist fehlgeschlagen.';
$string['guest_access_off'] = 'Der Gastzugang ist in diesem Kurs deaktiviert. Die Einstellung greift erst, wenn er aktiviert wird.';
$string['guest_display_name'] = '{$a} (Gast)';
$string['guest_join_not_allowed'] = 'Gäste können diesen Klassenraum nicht betreten. Melden Sie sich mit Ihrem Konto an, um teilzunehmen.';
$string['guest_name'] = 'Ihr Name';
$string['guest_name_help'] = 'Wird den anderen im Klassenraum angezeigt.';
$string['guest_name_missing'] = 'Bitte geben Sie Ihren Namen ein, um teilzunehmen.';
$string['guest_role'] = 'Rolle von Gästen';
$string['guest_role_desc'] = 'Die Rolle von Gästen für neue Aktivitäten. Lehrende können sie pro Aktivität ändern, sofern sie nicht gesperrt ist. Gäste sind das Gastkonto und Nutzer, die nicht in einem Kurs eingeschrieben sind, ihn aber über den Gastzugang öffnen.';
$string['guest_role_guest'] = 'Gast';
$string['guest_role_help'] = 'Die alfaview-Berechtigungsgruppe von Nutzern, die den Kurs als Gast aufrufen: das Gastkonto und Nutzer, die nicht im Kurs eingeschrieben sind, ihn aber über den Gastzugang öffnen. Moderatoren betreten den Raum immer als Moderator.';
$string['guest_role_none'] = 'Kein Zutritt';
$string['guest_role_participant'] = 'Teilnehmer';
$string['guest_role_spectator'] = 'Zuschauer';
$string['guests'] = 'Gäste';
$string['join_action'] = 'Betreten';
$string['join_button_label'] = 'In der alfaview App betreten';
$string['join_help_download'] = '<strong>Installieren Sie zuerst die alfaview App:</strong> <a href="https://alfaview.com/de/download" target="_blank">alfaview für Windows, macOS, Linux, iOS oder Android herunterladen</a>.';
$string['join_help_support'] = 'Brauchen Sie Hilfe? Besuchen Sie das <a href="https://support.alfaview.com" target="_blank">alfaview Support-Center</a>.';
$string['join_help_webclient'] = 'Können Sie die App nicht installieren? Nehmen Sie stattdessen im Browser teil.';
$string['join_link_create_error'] = 'Die Erstellung des Joinlinks für Raum/Benutzer ist fehlgeschlagen.';
$string['join_webclient_button_label'] = 'Im Browser betreten';
$string['meeting_cancel_error'] = 'Das alfaview Meeting konnte nicht abgesagt werden.';
$string['meeting_create_error'] = 'Das alfaview Meeting konnte nicht angelegt werden.';
$string['meeting_date'] = '{$a->start} – {$a->end}';
$string['meeting_date_label'] = 'Termin:';
$string['meeting_end'] = 'Ende';
$string['meeting_end_before_start'] = 'Das Ende muss nach dem Beginn liegen.';
$string['meeting_end_past'] = 'Das Ende muss in der Zukunft liegen.';
$string['meeting_ended'] = 'Dieses Meeting ist beendet.';
$string['meeting_missing'] = 'Dieser Klassenraum hat noch kein alfaview Meeting. Eine Lehrkraft muss in den Einstellungen der Aktivität einen Termin festlegen.';
$string['meeting_opens'] = 'Sie können ab {$a} betreten.';
$string['meeting_room_update_warning'] = 'Die Einstellungen wurden gespeichert, aber Warteraum und Untergruppen des alfaview Meetings konnten nicht geändert werden. Speichern Sie die Einstellungen später noch einmal.';
$string['meeting_start'] = 'Beginn';
$string['meeting_started'] = 'Das Meeting hat begonnen, deshalb können die Zeiten nicht mehr geändert werden.';
$string['meeting_update_error'] = 'Das alfaview Meeting konnte nicht geändert werden.';
$string['missingidandcmid'] = 'Es wurde kein alfaview Klassenraum angegeben.';
$string['modulename'] = 'alfaview Klassenraum';
$string['modulename_help'] = 'Nutzen Sie die alfaview Videokonferenz-Technologie um zuverlässige, qualitativ hochwertige Online-Seminare durchzuführen.';
$string['modulenameplural'] = 'alfaview Klassenräume';
$string['nonewmodules'] = 'In diesem Kurs gibt es keine alfaview Klassenräume.';
$string['pluginadministration'] = 'alfaview verwalten';
$string['pluginname'] = 'alfaview';
$string['privacy:metadata:alfaview'] = 'Um einen alfaview Klassenraum zu betreten, muss ein Teilnehmer einen Anzeigenamen vergeben. alfaview nutzt den Vor- und den Nachnamen eines Moodle-Nutzers und verbindet diese zu einer einzelnen Zeichenfolge. Nutzer des Gastkontos geben stattdessen einen Namen ein. Diese Zeichenfolge wird an den Server übermittelt und eine Stunde nach Verlassen des Konferenzraumes gelöscht.';
$string['privacy:metadata:alfaview:display_name'] = 'Der Anzeigename eines Teilnehmers in einem alfaview Klassenraum';
$string['room_get_error'] = 'Das Laden des alfaview-Raums ist fehlgeschlagen.';
$string['room_id'] = 'Raum auswählen';
$string['room_list_error'] = 'Das Auflisten der alfaview-Räume ist fehlgeschlagen.';
$string['room_missing'] = 'Dieser Klassenraum ist mit keinem alfaview-Raum verknüpft. Eine Lehrkraft muss in den Einstellungen der Aktivität einen Raum auswählen.';
$string['room_select'] = 'Raum suchen';
$string['room_select_help'] = 'Besuchen Sie <a href="https://app.alfaview.com/" target="_blank">Ihr alfaview-Konto</a> um weitere Räume zu erstellen.';
$string['settings'] = 'Konfiguration';
$string['settings_desc'] = 'alfaview konfigurieren';
$string['subroom_grouping'] = 'Gruppen von';
$string['subroom_grouping_all'] = 'Alle Gruppen des Kurses';
$string['subrooms'] = 'Untergruppen';
$string['subrooms_help'] = 'Das alfaview Meeting enthält eine Untergruppe für jede Moodle-Gruppe, benannt nach der Gruppe. Die Teilnehmenden betreten die Untergruppen selbst. Änderungen an den Gruppen werden beim Speichern der Aktivität übernommen.';
$string['subrooms_label'] = 'Eine Untergruppe pro Moodle-Gruppe';
$string['type'] = 'Art';
$string['type_help'] = 'Ein vorhandener Raum Ihres alfaview Accounts kann jederzeit und von mehreren Aktivitäten genutzt werden. Ein Meeting hat einen Termin und einen eigenen Raum, den das Plugin in Ihrem alfaview Account anlegt. Die Art kann später nicht geändert werden.';
$string['type_meeting'] = 'Geplantes Meeting';
$string['type_room'] = 'Vorhandener alfaview Raum';
$string['user_create_error'] = 'Die Erstellung des alfaview-Gruppenlinks für den Raum ist fehlgeschlagen.';
$string['waiting_room'] = 'Warteraum';
$string['waiting_room_help'] = 'Teilnehmende und Gäste warten, bis ein Moderator sie hereinlässt. Moderatoren betreten den Raum direkt.';
$string['waiting_room_label'] = 'Teilnehmende warten, bis ein Moderator sie hereinlässt';
$string['waiting_room_note'] = 'Begrüßungstext';
$string['webclient_blocked'] = 'Die Teilnahme im Browser ist für diesen Klassenraum deaktiviert. Bitte nutzen Sie die alfaview App.';
