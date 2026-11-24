# Changelog

## Unreleased — Marketplace review follow-up

- Verify live clean-browser login, signed-query removal, authenticated reload and
  block-context history using the existing authorised identity on Moodle 5.2.2;
  temporary local fixtures/permissions restored, publication remains deferred.
- Expose the existing SHA-512 organisation-login protocol through an autoloaded
  helper shared with the activity module; preserve redirect parameters/signatures.
- Cover synthetic protocol vectors and the actual redirect signature. Install
  both matching development branches together; the module's future release must
  require the block release that introduces this helper.
- Bind redirect links, permission checks, visits and events to a validated
  Biblioclub block instance; ignore caller-supplied context IDs (#7).
- Check the containing course/activity, personal dashboard ownership and public
  profile visibility before recording a visit or generating an EBS login link.
- Add offline tests against the actual redirect controller and real role overrides.
- Add read-only GitHub Actions structure/lint/PHPUnit checks on Moodle 5.2.2,
  PHP 8.4 and an isolated PostgreSQL 16 service (#6).
- Apply Moodle PHP coding conventions and check the block with `moodle-extra`
  in CI.
- Add the complete GPL v3 license at the package root (#3).
- Restore original Vadim Dvorovenko copyright notices alongside the fork author's
  notices in all derived PHP files, preserving the upstream years (#5).
- Use Moodle's password setting for the organisation secret: mask the field and
  both values in future configuration change-log entries (#4).
- Validate the organisation domain and block/link labels as plain text.
- Add regression tests using the actual settings, saved configuration and log.

## 2026-10-12 - v0.0.7

- Addressed Moodle review #1: return cached block content before rendering again.
- Initialise empty text for users without block capabilities; preserve Moodle link attributes.
- Addressed Moodle review #2: declare visit-table and external authentication metadata;
  implement context/user discovery, scoped export and all privacy deletion methods.
- Added privacy isolation and rendering regression tests.
- Minimum Moodle version is now 3.5.3 for the Privacy user-list API.
- Disabled automatic Moodle Plugins Directory submission on tag push.

## 2026-09-16 - v0.0.6

- Added full seamless-login support for the redesigned `biblioclub.ru`
  storefront.
- Switched browser authentication from the legacy compatibility host to the
  primary EBS site.
- Switched the organization-login signature from MD5 to SHA-512.
- Verified first-time authentication in a clean browser context and session
  persistence after a full page reload.

## 2026-09-14 - v0.0.5

- Restored seamless authentication after the Biblioclub storefront redesign.
- Routed the browser authentication handshake through the official legacy
  compatibility host.
- Verified installation and authentication on Moodle 5.2.2 with PHP 8.4.
