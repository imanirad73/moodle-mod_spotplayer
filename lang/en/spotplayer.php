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
$string['accesslimit_help'] = 'Which items of the SpotPlayer course the licence can open, using the numbers shown on the SpotPlayer course page. Examples: <code>0-</code> all content, <code>1-5</code> items 1 to 5, <code>1,4-6,10-</code> item 1, items 4 to 6 and item 10 onwards. When a student opens an item beyond the limit, SpotPlayer sends them to the support link set for the course in the SpotPlayer panel.

When you change the limit, the licences issued by this activity are updated in the background within a few minutes.';
$string['activitydeleted'] = 'Activity deleted';
$string['apiheading'] = 'SpotPlayer account';
$string['apikey'] = 'API key';
$string['apikey_desc'] = 'The API key shown on the dashboard of your SpotPlayer panel. SpotPlayer issues a new key when the panel password changes or the key is renewed; update this setting when that happens.';
$string['app_comingsoon'] = 'Coming soon';
$string['app_download'] = '1. Download and install the SpotPlayer app';
$string['app_heading'] = 'Watch in the SpotPlayer app';
$string['app_intro'] = 'Install the SpotPlayer app for your device. Open it, choose to add a new course, paste the licence key below, choose where to store the videos and confirm.';
$string['bulkissue'] = 'Create licences for all students without one';
$string['bulkissue_confirm'] = 'Create SpotPlayer licences for up to {$a} students who do not have one yet? Each licence uses credit of your SpotPlayer account. The licences are created in the background within a few minutes. Students who cannot open this activity (hidden, or not meeting its access restrictions) and students whose profile lacks the watermark field are skipped.';
$string['bulkissue_queued'] = 'The licences will be created in the background within a few minutes. Reload this page to see the progress.';
$string['bulkissue_running'] = 'Licences for the students without one are being created in the background.';
$string['cannotgetlicense'] = 'You cannot get a licence in this activity.';
$string['copylicensekey'] = 'Copy licence key';
$string['createlicense'] = 'Create licence';
$string['createlicensefor'] = 'Create licence for {$a}';
$string['devall'] = 'All devices';
$string['devandroid'] = 'Android';
$string['devicelimits'] = 'Set device limits';
$string['devicelimits_help'] = 'How many devices each student can activate their licence on. If not set, the default licence settings of your SpotPlayer panel apply.

*All devices* is the total and takes precedence over the limits per platform. For example, with All devices 2, Windows 1 and Web player 1, a student can use one Windows computer and one browser.

The Linux app and the web player cannot block screen recording. The limits apply to licences created after the change; edit existing licences in the SpotPlayer panel.';
$string['devicesheading'] = 'Devices';
$string['devios'] = 'iOS';
$string['devlinux'] = 'Linux';
$string['devmacos'] = 'macOS';
$string['devweb'] = 'Web player';
$string['devwindows'] = 'Windows';
$string['domain'] = 'Rebranding domain';
$string['domain_desc'] = 'Only if the SpotPlayer rebranding service is active on your account: the domain configured there, for example <code>app.example.com</code>. Leave empty to use SpotPlayer\'s own domain.';
$string['enrolledincourse'] = 'Enrolled';
$string['error_accesslimit'] = 'Enter numbers and ranges separated by commas, for example 0- or 1,4-6,10-.';
$string['error_api'] = 'SpotPlayer returned an error: {$a}';
$string['error_apiconnection'] = 'Could not connect to SpotPlayer. Please try again later.';
$string['error_apinotconfigured'] = 'The SpotPlayer API key is not set. Ask the site administrator to enter it in the SpotPlayer settings.';
$string['error_apiresponse'] = 'SpotPlayer returned an unexpected response. Please try again later. If this keeps happening, check the API key in the SpotPlayer settings.';
$string['error_devicelimit'] = 'Enter a whole number from {$a->min} to {$a->max}.';
$string['error_duplicatewatermark'] = 'Your licence cannot be created because its watermark text is already used by another user\'s licence for this SpotPlayer course. Please contact the site administrator.';
$string['error_emptywatermark'] = 'Your licence cannot be created because the profile field used for the video watermark is empty. Please complete your profile or contact your teacher.';
$string['error_importcourse'] = 'This licence does not include the SpotPlayer course you entered.';
$string['error_importexists'] = 'This user already has a licence for this SpotPlayer course.';
$string['error_importused'] = 'This licence is already recorded for another user.';
$string['error_importuser'] = 'This user cannot get a licence: the account is deleted or is the guest account.';
$string['error_invalidlicenseid'] = 'A SpotPlayer licence ID is 24 characters long and contains only the digits 0-9 and the letters a-f.';
$string['error_licenseunknown'] = 'It is not known whether your earlier licence request succeeded, because SpotPlayer did not answer clearly. To avoid creating and paying for a second licence, please contact your teacher.';
$string['error_locktimeout'] = 'Your licence is being created in another window. Please wait a moment and reload this page.';
$string['error_noteligible'] = 'This user cannot get a licence in this activity: they are not actively enrolled in the course, or not allowed to get a licence.';
$string['error_spcourseid'] = 'A SpotPlayer course ID is 24 characters long and contains only the digits 0-9 and the letters a-f. Copy it with the "Copy ID" button on the courses page of the SpotPlayer panel.';
$string['error_spcourselocked'] = 'This activity has already issued licences for its SpotPlayer course, so the course cannot be changed. Create a new activity for another SpotPlayer course.';
$string['error_spcoursemissing'] = 'This activity has no valid SpotPlayer course. Ask your teacher to set the SpotPlayer course ID in the activity settings.';
$string['error_updateaccesslimit'] = '{$a} licences could not be updated in SpotPlayer. The update will be tried again later.';
$string['error_webdevice'] = 'The web player is shown in this activity, so allow at least one web player device.';
$string['eventcoursemoduleinstancelistviewed'] = 'SpotPlayer activity list viewed';
$string['eventcoursemoduleviewed'] = 'SpotPlayer activity viewed';
$string['eventlicensecreated'] = 'SpotPlayer licence created';
$string['eventlicenseimported'] = 'SpotPlayer licence imported';
$string['filter_all'] = 'Show all licences';
$string['filter_notenrolled'] = 'Show only licences that may need attention';
$string['getlicense'] = 'Get my licence';
$string['getlicense_intro'] = 'To watch this course you need a personal SpotPlayer licence. Your {$a->field} ({$a->value}) will be shown as a watermark on the videos and sent to SpotPlayer together with your name.';
$string['getlicense_nowatermark'] = 'A licence cannot be created because the field "{$a}" in your profile is empty. Please complete your profile, or contact your teacher.';
$string['import'] = 'Import an existing licence';
$string['import_desc'] = 'Record a licence that already exists in your SpotPlayer account, for example one created in the SpotPlayer panel or by another website, as the licence of a user. The licence key is read from SpotPlayer; no new licence is created. The user then sees this licence in every activity of the SpotPlayer course.';
$string['importdone'] = 'The licence has been imported.';
$string['licensecreated'] = 'Your licence has been created.';
$string['licensecreatedfor'] = 'The licence of {$a} has been created.';
$string['licensefailed'] = 'Your licence could not be created.';
$string['licenseheading'] = 'New licences';
$string['licenseheading_desc'] = 'Template for the licence name shown in the SpotPlayer panel. Available placeholders: <code>{firstname}</code>, <code>{lastname}</code>, <code>{fullname}</code>, <code>{email}</code>, <code>{username}</code>, <code>{idnumber}</code>, <code>{phone1}</code>, <code>{phone2}</code> and <code>{profile_field_SHORTNAME}</code> for a custom profile field. The watermark text is chosen in each activity.';
$string['licenseid'] = 'SpotPlayer licence ID';
$string['licensekey'] = '2. Licence key';
$string['licensekeycopied'] = 'Licence key copied to the clipboard.';
$string['licenses'] = 'Licences';
$string['licensestatus'] = 'Licence';
$string['licensetime'] = 'Created';
$string['licenseunknown_student'] = 'It is not known whether your licence was created, because SpotPlayer did not answer clearly. Your teacher has been shown this and will resolve it; please contact them if it takes long.';
$string['modulename'] = 'SpotPlayer';
$string['modulename_help'] = 'The SpotPlayer activity gives each student their own licence for a course protected by SpotPlayer (spotplayer.ir). Students get a licence key for the SpotPlayer apps and, if enabled, can watch the course in the web player on this page. Videos show a watermark with the student\'s details.';
$string['modulenameplural'] = 'SpotPlayer activities';
$string['nametemplate'] = 'Licence name';
$string['nametemplate_desc'] = 'Name of the licence in the SpotPlayer panel. It is only shown to you, for searching.';
$string['newwindowlabel'] = '{$a} (opens in new window)';
$string['nolicenses_notenrolled'] = 'No licence needs attention: every licence belongs to an existing user who is still enrolled in the course of its activity.';
$string['nolicenses_site'] = 'No licences have been created yet.';
$string['nostudents'] = 'No one can get a licence in this activity yet. Students enrolled in the course appear here, with the status of their licence.';
$string['openinpanel'] = 'Open in SpotPlayer panel';
$string['openinpanelfor'] = 'Open the licence of {$a} in the SpotPlayer panel';
$string['panel'] = 'SpotPlayer panel';
$string['pluginadministration'] = 'SpotPlayer administration';
$string['pluginname'] = 'SpotPlayer';
$string['privacy:metadata:spotplayer'] = 'To create a licence, the plugin sends details about the user to the SpotPlayer service (spotplayer.ir).';
$string['privacy:metadata:spotplayer:course'] = 'The SpotPlayer course the licence is for.';
$string['privacy:metadata:spotplayer:name'] = 'The licence name, built with the template set by the administrator from the user\'s profile (for example first and last name; the template may also use the username, ID number, email, phone numbers or custom profile fields).';
$string['privacy:metadata:spotplayer:watermark'] = 'The watermark text shown on the videos, built from the user\'s profile, for example a mobile number.';
$string['privacy:metadata:spotplayer:webplayercookie'] = 'The SpotPlayer web player cookie of the user\'s browser, sent to app.spotplayer.ir to renew it when the user opens the web player.';
$string['privacy:metadata:spotplayer_license'] = 'SpotPlayer licences issued to users.';
$string['privacy:metadata:spotplayer_license:lasterror'] = 'The last error returned by SpotPlayer when the licence could not be created.';
$string['privacy:metadata:spotplayer_license:licenseid'] = 'The SpotPlayer licence ID.';
$string['privacy:metadata:spotplayer_license:licensekey'] = 'The licence key used in the SpotPlayer apps.';
$string['privacy:metadata:spotplayer_license:licenseurl'] = 'The path of the licence on the SpotPlayer download server.';
$string['privacy:metadata:spotplayer_license:name'] = 'The licence name sent to SpotPlayer.';
$string['privacy:metadata:spotplayer_license:spcourseid'] = 'The SpotPlayer course ID.';
$string['privacy:metadata:spotplayer_license:status'] = 'Whether the licence has been created, or the last attempt failed.';
$string['privacy:metadata:spotplayer_license:test'] = 'Whether the licence is a SpotPlayer test licence.';
$string['privacy:metadata:spotplayer_license:timecreated'] = 'When the licence was created.';
$string['privacy:metadata:spotplayer_license:timemodified'] = 'When the licence record was last changed.';
$string['privacy:metadata:spotplayer_license:userid'] = 'The user the licence belongs to.';
$string['privacy:metadata:spotplayer_license:watermark'] = 'The watermark text sent to SpotPlayer.';
$string['revokeinfo'] = 'Changing or revoking licences';
$string['revokeinfo_desc'] = 'Unenrolling a user, deleting this activity or deleting the course does not change the user\'s SpotPlayer licence: SpotPlayer offers no way to revoke a licence through its API, and the licence keeps working in the SpotPlayer apps. To change or disable a licence, open it in the SpotPlayer panel with the link shown in the licence list.';
$string['revokeinfo_site_desc'] = 'Unenrolling a user or deleting a course does not change the user\'s SpotPlayer licence: SpotPlayer offers no way to revoke a licence through its API, and the licence keeps working in the SpotPlayer apps. To change or disable a licence, open it in the SpotPlayer panel with the link shown in the licence list.';
$string['settings'] = 'Settings';
$string['sitelicenses'] = 'SpotPlayer licences';
$string['spcourseid'] = 'SpotPlayer course ID';
$string['spcourseid_help'] = 'The ID of the course in your SpotPlayer panel. On the courses page of the panel, use the "Copy ID" button next to the course. Each student gets one licence for this SpotPlayer course, even if it is used in several activities. Once the activity has issued licences, the SpotPlayer course cannot be changed.';
$string['spotplayer:addinstance'] = 'Add a new SpotPlayer activity';
$string['spotplayer:getlicense'] = 'Get a SpotPlayer licence';
$string['spotplayer:managelicenses'] = 'Manage SpotPlayer licences of other users';
$string['spotplayer:view'] = 'View SpotPlayer activity';
$string['spotplayer:viewlicenses'] = 'View SpotPlayer licences of other users';
$string['spotplayersettings'] = 'SpotPlayer';
$string['status_failed'] = 'Failed';
$string['status_issued'] = 'Issued';
$string['status_issued_test'] = 'Issued (test licence)';
$string['status_none'] = 'No licence yet';
$string['status_pending'] = 'Not finished';
$string['status_unknown'] = 'Unknown, check the panel';
$string['status_witherror'] = '{$a->status}: {$a->error}';
$string['summary_failed'] = 'Failed';
$string['summary_issued'] = 'Licences issued';
$string['summary_none'] = 'No licence yet';
$string['summary_students'] = 'Students';
$string['summary_unknown'] = 'Unknown';
$string['task_issuelicenses'] = 'Create SpotPlayer licences for an activity';
$string['task_updateaccesslimit'] = 'Send the access limit of an activity to its SpotPlayer licences';
$string['testlicense'] = 'This is a test licence. It stops working after one week or when another test licence is created.';
$string['testmode'] = 'Test licences';
$string['testmode_desc'] = 'Create SpotPlayer test licences instead of real ones. Each new test licence replaces the previous test licence of your SpotPlayer account, and SpotPlayer deletes test licences after one week. Use only to try the plugin; turn it off before students start using it.';
$string['tryagain'] = 'Try again';
$string['tryagainanyway'] = 'Try again anyway';
$string['tryagainanywayfor'] = 'Try again anyway for {$a}';
$string['tryagainfor'] = 'Try again for {$a}';
$string['userdeleted'] = 'Deleted user';
$string['watermarkfield'] = 'Watermark';
$string['watermarkfield_email'] = 'Email address';
$string['watermarkfield_help'] = 'The profile field shown as a watermark on the student\'s videos, so a leaked copy can be traced to the student. The value is fixed when the licence is created.

Email address is recommended: Moodle identifies users by it, and by default a new email address only takes effect after the user confirms it.

Mobile phone and Phone are not recommended unless users cannot change them freely: for example, when the sign-in method identifies users by that number, or when the field is locked in the authentication settings. Otherwise a user can enter a wrong number, or someone else\'s, before getting the licence, and the watermark no longer identifies them.

If the student already has a licence for this SpotPlayer course from another activity, that licence is shown and this setting does not change it.';
$string['watermarkfield_phone1'] = 'Phone';
$string['watermarkfield_phone2'] = 'Mobile phone';
$string['watermarktext'] = 'Watermark text';
$string['watermarkwarning'] = 'The videos of this course carry visible and hidden watermarks. Copying or sharing them can be traced and may lead to legal action.';
$string['webplayer'] = 'Show the web player';
$string['webplayer_error'] = 'The web player could not be opened. Reload the page and try again, or use the SpotPlayer app.';
$string['webplayer_error_detail'] = 'SpotPlayer says: {$a}';
$string['webplayer_heading'] = 'Watch in the browser';
$string['webplayer_help'] = 'Show the SpotPlayer web player on the activity page, so students can watch the course in the browser. Activating the licence in a browser uses one of the licence\'s devices. Students can always use the licence key in the SpotPlayer apps.';
$string['webplayer_open'] = 'Open the web player';
$string['webplayer_warning'] = 'Opening the web player activates your licence in this browser and uses one of the devices allowed for your licence. After that you can watch in the browser only on this device and in this browser. If all devices of your licence are already in use, for example by the SpotPlayer app, the web player cannot be opened.';
