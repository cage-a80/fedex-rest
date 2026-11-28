# Changelog

## v2.0.0

### Breaking changes

- Require PHP 8.3 as the minimum version.
- Declare FedEx class constants as `string`. Subclasses that override a constant must also declare it as `string`.

### Added

- Laravel 12 and 13 compatibility, verified with PHP 8.6.
- Integration tests for authentication, token caching, rate requests, retries, and response parsing. Run them with `composer test`.

### Fixed

- Load the package configuration defaults and resolve the current settings when creating the FedEx client.
- Reuse valid authentication tokens, refresh expired tokens, and handle tokens whose lifetime is too short to cache.
- Report invalid authentication and rate responses with `FedExException`.
- Declare nullable parameters explicitly for compatibility with newer PHP versions.
