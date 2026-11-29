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

/**
 * English strings for mod_spotplayer.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accesslimit'] = 'Access limit';
$string['accesslimit_help'] = 'Which items of the SpotPlayer course the licence can open, using the numbers shown on the SpotPlayer course page. Examples: <code>0-</code> all content, <code>1-5</code> items 1 to 5, <code>1,4-6,10-</code> item 1, items 4 to 6 and item 10 onwards. When a student opens an item beyond the limit, SpotPlayer sends them to the support link set for the course in the SpotPlayer panel.';
$string['apiheading'] = 'SpotPlayer account';
$string['apikey'] = 'API key';
$string['apikey_desc'] = 'The API key shown on the dashboard of your SpotPlayer panel. SpotPlayer issues a new key when the panel password changes or the key is renewed; update this setting when that happens.';
$string['domain'] = 'Rebranding domain';
$string['domain_desc'] = 'Only if the SpotPlayer rebranding service is active on your account: the domain configured there, for example <code>app.example.com</code>. Leave empty to use SpotPlayer\'s own domain.';
$string['error_accesslimit'] = 'Enter numbers and ranges separated by commas, for example 0- or 1,4-6,10-.';
$string['error_api'] = 'SpotPlayer returned an error: {$a}';
$string['error_apiconnection'] = 'Could not connect to SpotPlayer. Please try again later.';
$string['error_apinotconfigured'] = 'The SpotPlayer API key is not set. Ask the site administrator to enter it in the SpotPlayer settings.';
$string['error_apiresponse'] = 'SpotPlayer returned an unexpected response. Please try again later. If this keeps happening, check the API key in the SpotPlayer settings.';
$string['error_duplicatewatermark'] = 'Your licence cannot be created because its watermark text is already used by another user\'s licence for this SpotPlayer course. Please contact the site administrator.';
$string['error_emptywatermark'] = 'Your licence cannot be created because the information used for the video watermark (for example your mobile number) is missing from your profile. Please complete your profile or contact the site administrator.';
$string['error_invalidlicenseid'] = 'A SpotPlayer licence ID is 24 characters long and contains only the digits 0-9 and the letters a-f.';
$string['error_locktimeout'] = 'Your licence is being created in another window. Please wait a moment and reload this page.';
$string['error_spcourseid'] = 'A SpotPlayer course ID is 24 characters long and contains only the digits 0-9 and the letters a-f. Copy it with the "Copy ID" button on the courses page of the SpotPlayer panel.';
$string['eventcoursemoduleinstancelistviewed'] = 'SpotPlayer activity list viewed';
$string['eventcoursemoduleviewed'] = 'SpotPlayer activity viewed';
$string['eventlicensecreated'] = 'SpotPlayer licence created';
$string['licenseheading'] = 'New licences';
$string['licenseheading_desc'] = 'Templates for the licence name and watermark text. Available placeholders: <code>{firstname}</code>, <code>{lastname}</code>, <code>{fullname}</code>, <code>{email}</code>, <code>{username}</code>, <code>{idnumber}</code>, <code>{phone1}</code>, <code>{phone2}</code> and <code>{profile_field_SHORTNAME}</code> for a custom profile field. A licence is not created if the result is empty.';
$string['modulename'] = 'SpotPlayer';
$string['modulename_help'] = 'The SpotPlayer activity gives each student their own licence for a course protected by SpotPlayer (spotplayer.ir). Students get a licence key for the SpotPlayer apps and, if enabled, can watch the course in the web player on this page. Videos show a watermark with the student\'s details.';
$string['modulenameplural'] = 'SpotPlayer activities';
$string['nametemplate'] = 'Licence name';
$string['nametemplate_desc'] = 'Name of the licence in the SpotPlayer panel. It is only shown to you, for searching.';
$string['pluginadministration'] = 'SpotPlayer administration';
$string['pluginname'] = 'SpotPlayer';
$string['privacy:metadata:spotplayer'] = 'To create a licence, the plugin sends details about the user to the SpotPlayer service (spotplayer.ir).';
$string['privacy:metadata:spotplayer:course'] = 'The SpotPlayer course the licence is for.';
$string['privacy:metadata:spotplayer:name'] = 'The licence name, built from the user\'s profile.';
$string['privacy:metadata:spotplayer:watermark'] = 'The watermark text shown on the videos, built from the user\'s profile, for example a mobile number.';
$string['privacy:metadata:spotplayer_license'] = 'SpotPlayer licences issued to users.';
$string['privacy:metadata:spotplayer_license:licenseid'] = 'The SpotPlayer licence ID.';
$string['privacy:metadata:spotplayer_license:licensekey'] = 'The licence key used in the SpotPlayer apps.';
$string['privacy:metadata:spotplayer_license:name'] = 'The licence name sent to SpotPlayer.';
$string['privacy:metadata:spotplayer_license:spcourseid'] = 'The SpotPlayer course ID.';
$string['privacy:metadata:spotplayer_license:timecreated'] = 'When the licence was created.';
$string['privacy:metadata:spotplayer_license:userid'] = 'The user the licence belongs to.';
$string['privacy:metadata:spotplayer_license:watermark'] = 'The watermark text sent to SpotPlayer.';
$string['revokeinfo'] = 'Changing or revoking licences';
$string['revokeinfo_desc'] = 'Unenrolling a user, deleting this activity or deleting the course does not change the user\'s SpotPlayer licence: SpotPlayer offers no way to revoke a licence through its API, and the licence keeps working in the SpotPlayer apps. To change or disable a licence, open it in the SpotPlayer panel with the link shown in the licence list.';
$string['settings'] = 'Settings';
$string['sitelicenses'] = 'SpotPlayer licences';
$string['spcourseid'] = 'SpotPlayer course ID';
$string['spcourseid_help'] = 'The ID of the course in your SpotPlayer panel. On the courses page of the panel, use the "Copy ID" button next to the course. Each student gets one licence for this SpotPlayer course, even if it is used in several activities.';
$string['spotplayer:addinstance'] = 'Add a new SpotPlayer activity';
$string['spotplayer:getlicense'] = 'Get a SpotPlayer licence';
$string['spotplayer:managelicenses'] = 'Manage SpotPlayer licences of other users';
$string['spotplayer:view'] = 'View SpotPlayer activity';
$string['spotplayer:viewlicenses'] = 'View SpotPlayer licences of other users';
$string['spotplayersettings'] = 'SpotPlayer';
$string['testmode'] = 'Test licences';
$string['testmode_desc'] = 'Create SpotPlayer test licences instead of real ones. Each new test licence replaces the previous test licence of your SpotPlayer account, and SpotPlayer deletes test licences after one week. Use only to try the plugin; turn it off before students start using it.';
$string['watermarktemplate'] = 'Watermark text';
$string['watermarktemplate_desc'] = 'Text shown as a watermark on the videos. Use a value that identifies the user and is unique, such as a verified mobile number: SpotPlayer rejects a licence whose watermark text is already used by another licence of the same course.';
$string['webplayer'] = 'Show the web player';
$string['webplayer_help'] = 'Show the SpotPlayer web player on the activity page, so students can watch the course in the browser. Activating the licence in a browser uses one of the licence\'s devices. Students can always use the licence key in the SpotPlayer apps.';
