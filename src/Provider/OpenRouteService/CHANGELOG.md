# Change Log

The change log describes what is "Added", "Removed", "Changed" or "Fixed" between each release.

## Unreleased

### Fixed

- Use `https://api.heigit.org/pelias/v1`: openrouteservice removed `api.openrouteservice.org` on 2026-11-24, and requests to it now return `410 Gone`

## 1.4.0

### Added

- Add support for PHP Geocoder 5

## 1.3.0

### Added

- Add support for PHP 8.1
- Add GitHub Actions workflow

### Removed

- Drop support for PHP 7.3

### Changed

- Migrate from PHP-HTTP to PSR-18 client

## 1.2.0

### Added

- Add support for PHP 8.0

### Removed

- Drop support for PHP 7.2

### Changed

- Upgrade PHPUnit to version 9

## 1.1.0

### Removed

- Drop support for PHP < 7.2

## 1.0.0

First release of this provider.
