# Public API

This file lists the public surface of `sandermuller/phpstan-preset`. Anything outside it is internal and can change in any release.

## Versioning

The major and minor version follow PHPStan. Package `2.4.x` requires `phpstan/phpstan: ~2.4.0`; when PHPStan releases 2.5.0, the package releases `2.5.0` with `~2.5.0` after its boot tests pass. The patch number belongs to this package. Require the package with `^2.4`.

A patch release can change what the presets do: a new default, ignore or detection. Each release note lists every change in which errors PHPStan reports. Removing a default waits for the next minor version, because a `without*()` call for that default then throws, and the release notes list the removal as breaking.

The parameters of `Preset::app()` and `Preset::package()` do not change in a way that breaks existing calls inside one minor version.

## Stable surface

### Classes

- `SanderMuller\PhpstanPreset\Preset`: the entry point.

### Methods

- `Preset::app(?string $projectRoot = null): PHPStanConfig`: the preset for Laravel applications.
- `Preset::package(?string $projectRoot = null): PHPStanConfig`: the preset for Composer packages.

Both return `SanderMuller\PhpstanPhpConfig\PHPStanConfig` from `sandermuller/phpstan-php-config`, so that package's public API is part of this one. The preset requires it at `^1.4`; a builder `2.0` comes with a new preset minor version.

## Internal (not covered by semver)

Everything under `SanderMuller\PhpstanPreset\Internal`, the bootstrap file in `resources/`, and anything marked `@internal`.
