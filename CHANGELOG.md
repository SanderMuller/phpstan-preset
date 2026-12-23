# Changelog

All notable changes to `sandermuller/phpstan-preset` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## v2.4.7 - 2026-12-23

### Changed

- Limited the `Pest.php` search of `pestphp/pest-plugin-phpstan` 5.3 and later to `tests` (#8).
  To add a folder with another `Pest.php`:
  ```php
  ->withParameters([
      'pest' => ['configPaths' => ['packages/api/tests']],
  ])
  ```

### Fixed

- Fixed slow PHPStan runs in a checkout with many worktrees under `.claude/worktrees` (#8).

**Full changelog:** https://github.com/SanderMuller/phpstan-preset/compare/v2.4.6...v2.4.7

## v2.4.6 - 2026-12-23

### Changed

- Turned off type-perfect's `narrow_param` by default (#7).
  PHPStan reports an ignore for `typePerfect.narrowPrivateClassMethodParamType` that no longer matches, so remove it. To keep the rule:
  ```php
  ->withParameters([
      'type_perfect' => ['narrow_param' => true],
  ])
  ```

**Full changelog:** https://github.com/SanderMuller/phpstan-preset/compare/v2.4.5...v2.4.6

## v2.4.5 - 2026-12-23

### Changed

- `Preset::app()` now also analyses `.config` and `bootstrap` when they exist, so PHPStan can report new errors there (#6).
  Apps that call `withPaths()` see no change.
- `Preset::app()` no longer reports `Model::make()`, with Larastan and with `calebdw/phpstan-laravel` (#6).
  An inline ignore or baseline entry for this rule now matches nothing. Remove it, or PHPStan reports it.
- `Preset::app()` now ignores the creation of project-boost-laravel's internal `BladeRenderer` in `.config/boost.php` (#6).
- Raised the required `sandermuller/phpstan-php-config` to 1.4, which adds `withAdditionalPaths()` and `rawMessage` (#6).

**Full changelog:** https://github.com/SanderMuller/phpstan-preset/compare/v2.4.4...v2.4.5

## v2.4.4 - 2026-12-22

A new Laravel app now starts with 0 PHPStan errors. `Preset::app()` ignores two errors that Larastan and `calebdw/phpstan-laravel` report in Laravel's own skeleton files:

- `rtrim(env('APP_URL', ...))` in `config/filesystems.php`
- the generated `@return array<string, mixed>` on a factory's `definition()` in `database/factories`

Both ignores match the exact message, so other errors in those files are still reported. You can remove your own ignores and baseline entries for these two. A baseline entry that now matches nothing makes PHPStan fail until you remove it. Packages see no change.

**Full Changelog**: https://github.com/SanderMuller/phpstan-preset/compare/v2.4.3...v2.4.4

## v2.4.3 - 2026-12-22

The preset now brings the PHPUnit and Mockery extensions, and turns on three more type-perfect checks. An app or package can get new errors after this update.

- `phpstan/phpstan-phpunit` and `phpstan/phpstan-mockery` are required packages. Remove them from your own `composer.json`. A project that did not have them also gets the PHPUnit rules and Mockery's types.
- `type_perfect.no_param_type_removal`, `no_isset_on_object` and `no_empty_on_object` are on. They report a child method that drops a parent's parameter type, and `isset()` or `empty()` on an object where `instanceof` fits.

Turn a check off with:

```php
->withParameters(['type_perfect' => ['no_isset_on_object' => false]])
```

**Full Changelog**: https://github.com/SanderMuller/phpstan-preset/compare/v2.4.2...v2.4.3

## v2.4.2 - 2026-12-22

`Preset::app()` sets more by default. An app can get new errors after this update; packages see no change.

- `projectType` is `closed`.
- With `hihaho/phpstan-rules` and an `App\` namespace, `swallowedException` and `unescapedHtml` check `App`. With Livewire installed, `unlockedLivewireIdProperty` does too.
- With `calebdw/phpstan-laravel`, `laravel.modelPropertyType` is on, and Eloquent's `Model` and `Builder` are in `laravel.staticMacroClasses`.

The preset now requires `sandermuller/phpstan-php-config` 1.3, which adds `identifiers` to `withIgnoredError()` and adds `withStubbedMethods()`.

Remove these settings from your own `phpstan.php` if you have them. To turn a namespace rule off:

```php
->withParameters(['swallowedException' => ['namespaces' => []]], replace: true)
```

**Full Changelog**: https://github.com/SanderMuller/phpstan-preset/compare/v2.4.1...v2.4.2

## v2.4.1 - 2026-12-22

Fewer ignores in a package's own `phpstan.php`.

- `Preset::package()` ignores a test's use of the package's own `@internal` API: Pest test files have no namespace, so PHPStan counted every such use as outside the package. The ignore matches only the namespaces in your `autoload.psr-4`, so a test that uses another package's internal API is still reported. Remove your own `*.internalClass` and `*.internalEnum` test ignores; PHPStan reports each one that no longer matches.
- With orchestra/testbench installed, `Preset::package()` ignores `Cannot call method …() on Application|null` in `tests/*`: Testbench types `$this->app` as nullable.
- The Larastan bootstrap file falls back to the installed laravel/framework version when `Application` does not autoload yet, so a project can drop its own `phpstan-bootstrap.php` that does the same.
- Composer now refuses hihaho/phpstan-rules below 4.2. Older releases do not ship the `facade-spy` and `carbon-strict-mode` presets, which the preset then left out without a warning.
- Requires sandermuller/phpstan-php-config 1.2, so your `phpstan.php` can use its new `withService()`, `withReplacedParameter()`, `withStubFiles()`, `withScanFiles()` and the `messages:` and `count:` arguments of `withIgnoredError()`.

**Full Changelog**: https://github.com/SanderMuller/phpstan-preset/compare/v2.4.0...v2.4.1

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
