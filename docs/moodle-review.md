# Moodle Plugins Directory review — block v0.0.8

`block_biblioclub_ru` v0.0.8 has Moodle build number `2026112500`. Install or
update this block before installing the companion book module v1.12. Both
packages declare Moodle 3.5.3 as their minimum. Runtime verification was
performed on Moodle 5.2.2, PHP 8.4.25 and PostgreSQL 16.

## Changes for this review

- **#3–#5.** Include the full GPL text and original upstream notices. Use
  Moodle's password setting for the organisation key and mask the key in
  future configuration change logs.
- **#6.** Add CI for package validation, PHP syntax, Moodle coding standards
  and the block's PHPUnit suite.
- **#7.** Resolve the block instance and its parent context on the server.
  Check access before issuing a signed redirect or recording a visit.
- Provide the public `block_biblioclub_ru\organisation_login` class for the
  block and companion module to share the SHA-512 signing implementation.

The block stores the Moodle user ID, block context ID and visit timestamp.
Its Privacy API declares this history and the identity data sent to Biblioclub.

## Verification

- Upgraded the block from v0.0.7 with the existing module still installed.
  Organisation settings and existing visit history were preserved.
- The extracted ZIP passes Moodle Plugin CI 4.5.11 `validate`, `phplint` and
  `phpcs --standard=moodle-extra --max-warnings=0`.
- The two plugin suites pass 75 tests and 313 assertions. They cover block
  permissions, redirect context, privacy operations and signature generation.
- Chromium verified the same login code on Moodle 5.2.2 against Biblioclub.
  A clean browser signed in through the block and stayed signed in on reload.

## Suggested resubmission message

> Please review Biblioclub login block v0.0.8 together with the companion book
> module v1.12. The block includes the licence and original notices, protects
> the organisation key in configuration logs and checks access to the actual
> block before signing a redirect. The module requires this block version for
> the shared signature implementation. Please approve the block before the
> dependent module.
