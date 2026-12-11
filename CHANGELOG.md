# Changelog

All notable changes are listed here. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versions follow `MAJOR.MINOR.PATCH`.

## [1.9.6]
### Added
- First public release on GitHub under the **MIT license**; documentation, CI and release automation.
### Changed
- New compact, floating **liquid-glass bottom navigation** with a raised glossy Assistant button (the separate chat button was removed).
- Light theme AI accent is now indigo. Dark theme colours and the trolleys icon are unchanged.
- Settings wording for approvals now covers Telegram **and** Bale.

## [1.9.5]
### Added
- **Messenger approvals through n8n**: new sign-up requests are posted to a bot with Approve / Reject buttons; decisions call a secured WordPress endpoint (`POST /wp-json/pinomed/v1/registrations/decide`). Queued delivery with retries, audit log entries (`via: telegram`), settings screen with test button.
- Trolleys: search now also finds **shelves and items**, with highlighted matches.
### Changed
- Trolley cards redesigned; the "Start checklist" button was removed from the trolleys page.
### Fixed
- Long item or shelf names no longer stretch the trolley detail page.

## [1.9.4]
- Baseline of this repository. Earlier history was not recorded.
