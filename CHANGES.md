# Changelog

All notable changes to this plugin are documented in this file.

## [1.0.1] - 2026-12-13

### Fixed
- The accessible label of the SpotPlayer panel link is one translatable string instead of joined text.
- The clipboard handling of the licence key is loaded by the plugin's AMD module instead of inline JavaScript.

### Changed
- README: installation from the Moodle plugins directory, with a link to the plugin page.

## [1.0.0] - 2026-12-01

First stable release. No changes since 0.9.1.

## [0.9.1] - 2026-12-01

### Changed
- Spacing of the licence notice in the teacher view, the web player section and the licence import form.

## [0.9.0] - 2026-12-01

First public release (beta).

### Added
- Activity linked to one SpotPlayer course, with an access limit, a choice of watermark (email address,
  mobile phone or phone), optional device limits and a web player option.
- Site settings for the SpotPlayer API key, rebranding domain, test licences and the licence name template.
- SpotPlayer API client for creating, editing and reading licences.
- Licence issuing: at most one licence per user and SpotPlayer course, with checks for an empty or
  already used watermark, and a log event when a licence is created.
- Student page: request the licence, copy the licence key, download links for the SpotPlayer apps and
  the SpotPlayer web player (opened on request, as it uses one of the licence devices).
- Cookie sync URL for the SpotPlayer web player.
- Teacher licence list in the activity: summary, status per student, link to the SpotPlayer panel,
  download, and creating or retrying the licence of a student.
- Site licence list for administrators, with a filter for users no longer enrolled.
- Bulk creation of the missing licences of an activity, in the background, after confirmation.
- A changed access limit is sent to the licences issued by the activity, in the background.
- Import of an existing SpotPlayer licence as the licence of a user.
- SpotPlayer logo as the activity icon, shown in its own colours.
- Backup and restore of activity settings (licences are not part of a backup).
- Licences whose creation ended without a clear answer from SpotPlayer are marked unknown and can only be
  retried by staff, to avoid paying twice; the SpotPlayer course of an activity is locked once it has issued
  licences.
- Licences are only offered to enrolled students who can open the activity; teacher lists follow the site's
  user identity settings; the site list keeps licences of deleted users.
- Privacy API provider, English and Persian language strings.
