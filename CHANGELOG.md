# Changelog

All notable changes to `laravel-rotation` will be documented in this file

## 1.3.0 - 2026-12-07

- Dropped support for Laravel 10 and PHP 8.1
- Added autoupdates to APP_PREVIOUS_KEYS environment variable for more graceful re-encryptions
- Bumped PHPStan level to 10
- Added PHP 8.6 to workflow matrices

## 1.2.0 - 2026-05-22

- Added support for Laravel 13 and PHP 8.5

## 1.1.0 - 2025-03-18

- Added support for Laravel 12 and Larastan 3
- Bump PHPStan level to 9
- Add ConfigurationException for improved messaging around incorrectly configured settings

## 1.0.0 - 2024-04-02

- Added support for Laravel 11 and dropped support for Laravel 9.

## 0.6.0 - 2023-03-17

Code was made stricter to conform to PHPStan level 8:

- For the `RotatesApplicationKey` contract and `Rotater` class, `getTable()`, `getPrimaryKey()`, and `getColumn()` must return a string instead of ?string. A new `CouldNotParseIdentifierException` class is provided for handling identifiers that cannot be parsed. `getCount()` must return an int instead of ?int.
- Switch from using PHPStan directly to Larastan
- Update tests to handle `CouldNotParseIdentifierException`

## 0.5.0 - 2023-02-23

### What's Changed

- Added Laravel 10 support
- Dropped PHP 7.4 support
- Dropped Laravel 8 support
- Improved typing according to PHPStan recommendations

**Full Changelog**: https://github.com/ivinteractive/laravel-rotation/compare/v0.4.1...v0.5.0