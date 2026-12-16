# Changelog

All notable changes to `laravel-lockout` will be documented in this file.

## 1.3.0 - 2026-12-16

### Security

* Identifiers are trimmed, lowercased and transliterated before counting failed attempts. On databases with case-insensitive collations, case variants of the same email previously had separate counters, so the lockout threshold could be bypassed.
* Unlock links are single-use: the token is consumed on first use, replaced when a newer link is sent and revoked when the account is unlocked in any other way.

### Fixes

* Non-string login identifiers no longer cause a 500 in the middleware or in the failed-attempt listener.
* The unlock route runs through the `web` middleware group, so the status and error messages reach the user.

### Breaking changes

* Laravel 11 is no longer supported (it no longer receives security fixes). Supported: Laravel 12 and 13 on PHP 8.3 to 8.5.
* Unlock links sent by earlier versions carry no token and are rejected: affected users can wait for the lock to expire or trigger a new link.

### Other

* README: new security considerations section; documented `auto_unlock_hours` default aligned with the config (1 hour).
* CI runs on pull requests, covers PHP 8.5 and adds a `composer audit` job.

**Full Changelog**: https://github.com/beliven-it/laravel-lockout/compare/1.2.0...1.3.0

## 1.2.0 - 2026-05-13

### What's Changed

* chore(deps): bump dependabot/fetch-metadata from 2.4.0 to 2.5.0 by @dependabot\[bot\] in https://github.com/beliven-it/laravel-lockout/pull/4
* chore(deps): bump actions/checkout from 5 to 6 by @dependabot\[bot\] in https://github.com/beliven-it/laravel-lockout/pull/3
* feat: add support for laravel 13 by @beliven-fabrizio-gortani in https://github.com/beliven-it/laravel-lockout/pull/8

### New Contributors

* @dependabot\[bot\] made their first contribution in https://github.com/beliven-it/laravel-lockout/pull/4

**Full Changelog**: https://github.com/beliven-it/laravel-lockout/compare/1.1.0...1.2.0

## 1.1.0 - 2025-11-05

### What's Changed

* Feat/logout on login by @beliven-fabrizio-gortani in https://github.com/beliven-it/laravel-lockout/pull/2

**Full Changelog**: https://github.com/beliven-it/laravel-lockout/compare/1.0.0...1.1.0

## 1.0.0 - 2025-11-02

**Full Changelog**: https://github.com/beliven-it/laravel-lockout/commits/1.0.0
