# Changelog

All notable changes to `sandermuller/phpstan-preset` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## v2.4.0 - 2026-12-21

First release. One PHPStan setup for Laravel applications and one for Composer packages, written as `phpstan.php`:

```php
return Preset::app()->build();
```

- Level `max`, bleeding edge, the baseline when it exists, and the five flags that no level turns on.
- Brings PHPStan 2.4, strict-rules, deprecation-rules, type-coverage, cognitive-complexity and spaze/phpstan-disallowed-calls, and configures each.
- Configures Larastan, symplify/phpstan-rules and hihaho/phpstan-rules when you install them. For apps, it derives hihaho's `routeFiles` and `routeBindingProviders` from your `routes/` and `app/Providers/`.
- Ignores the Laravel false positives that strict-rules reports on the Eloquent builder, `Request` and the skeleton's config files.

Requires PHP 8.4 and an allowed `phpstan/extension-installer` plugin. Keep a `phpstan.neon.dist` with `includes: [phpstan.php]`. Composer refuses Larastan below 3.4, hihaho/phpstan-rules below 4.0, symplify/phpstan-rules below 14.19, Mockery below 1.6.13 and `rector/type-perfect`.

```
composer require --dev "sandermuller/phpstan-preset:^2.4"
```
