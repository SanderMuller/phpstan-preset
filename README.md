# PHPStan Preset

[![Latest Version on Packagist](https://img.shields.io/packagist/v/sandermuller/phpstan-preset.svg?style=flat-square)](https://packagist.org/packages/sandermuller/phpstan-preset)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/sandermuller/phpstan-preset/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/sandermuller/phpstan-preset/actions?query=workflow%3Arun-tests+branch%3Amain)
[![License](https://img.shields.io/packagist/l/sandermuller/phpstan-preset.svg?style=flat-square)](LICENSE)

Every project copies the same PHPStan setup into its `phpstan.neon.dist`: the extensions, their parameters, and the ignores for Laravel's false positives. The copies drift apart with each release. This package keeps that setup in one preset for Laravel applications and one for Composer packages, so your config holds only what is specific to your project.

## Installation

```bash
composer require --dev sandermuller/phpstan-preset:^2.4
```

Requires PHP 8.4. The preset brings PHPStan 2.4 and the extensions every project uses: strict-rules, deprecation-rules, phpstan-phpunit, phpstan-mockery, type-coverage, cognitive-complexity and spaze/phpstan-disallowed-calls. Remove them from your own `composer.json`, unless you pin a narrower version on purpose. `phpstan/extension-installer` must be allowed in `config.allow-plugins`, or the preset throws.

## Usage

PHPStan only looks for NEON files, so keep a `phpstan.neon.dist` that includes `phpstan.php`:

```neon
includes:
    - phpstan.php
```

For a Laravel application, `phpstan.php`:

```php
<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

return Preset::app()
    ->withIgnoredError(identifier: 'argument.type', paths: ['tests/Legacy/*'])
    ->build();
```

For a Composer package, use `Preset::package()`. Each factory returns a [`PHPStanConfig`](https://github.com/sandermuller/phpstan-php-config) builder: add your own paths, ignores and parameters, and always end with `->build()`.

## What the presets set up

Both profiles: level `max`, bleeding edge, `phpstan-baseline.neon` when it exists, `tmpDir` `.cache/phpstan`, a PhpStorm `editorUrl`, `treatPhpDocTypesAsCertain: false`, and the five `checkTooWide…` and `report…` flags that no level turns on. Paths are each of `.config`, `app`, `bootstrap`, `config`, `database`, `routes`, `tests` (app) or `src`, `tests`, `workbench` (package) that exists. The app profile excludes `bootstrap/cache` and `.cache`, and sets `projectType: closed`.

Each extension is configured only when extension-installer loads it:

| Extension | What the preset sets |
|---|---|
| phpstan-strict-rules | `allRules: true` |
| type-coverage | 100% return, param, property and constant types; type-perfect `null_over_false`, `narrow_return`, `no_param_type_removal`, `no_isset_on_object`, `no_empty_on_object` |
| cognitive-complexity | class 80, function 20 |
| spaze/phpstan-disallowed-calls | the dangerous, execution and insecure call sets |
| symplify/phpstan-rules | all sets off, 11 hand-picked rules |
| pestphp/pest-plugin-phpstan | from 5.3: `pest.configPaths` is `tests`, so the plugin does not search the whole project root, such as `.claude/worktrees`, for `Pest.php` |
| larastan/larastan | app: turns on `checkModelProperties`, `checkModelAppends`, `checkConfigTypes`, `noEnvCallsOutsideOfConfig`, and turns off `noModelMake`. Both: a bootstrap file that defines `LARAVEL_VERSION` when Larastan does not, from `Application::VERSION` or else from the installed laravel/framework version |
| calebdw/phpstan-laravel | app: `laravel.modelPropertyType: true`, and Eloquent's `Model` and `Builder` in `laravel.staticMacroClasses`, and `laravel.rules.modelMake: false` |
| hihaho/phpstan-rules | from 4.2: `facade-spy` (with Mockery), `carbon-strict-mode` (with Carbon); app: the named-argument manifest (with hihaho/rector-rules), `routeFiles` and `routeBindingProviders` derived from `routes/` and `app/Providers/`; for an app with the `App\` namespace, `swallowedException`, `unescapedHtml` and (with Livewire) `unlockedLivewireIdProperty` check `App` |

<details>
<summary>The ignores the preset adds</summary>

| Ignore | When |
|---|---|
| `trait.unused` | always |
| `method.internalClass` in `tests/*` (Pest's expectation API) | always |
| `staticMethod.alreadyNarrowedType`, `method.alreadyNarrowedType` in `tests/*` | app |
| Use of the package's own `@internal` API in `tests/*`, matched on the namespaces in `autoload.psr-4`. Another package's internal API is still reported | package |
| `method.nonObject` on Testbench's `Application\|null` `$this->app` in `tests/*` | package with orchestra/testbench |
| `symplify.noDynamicName` in `tests/*` | symplify |
| `staticMethod.dynamicCall` on the Eloquent builder and `Request` | Larastan with strict-rules |
| Creating project-boost-laravel's internal `BladeRenderer` in `.config/boost.php` | app |
| `arrayFilter.strict` in `config/app.php` and `config/database.php` | app with strict-rules and laravel/framework |
| `argument.type` on `rtrim(env('APP_URL', ...))` in `config/filesystems.php` | app with Larastan or phpstan-laravel |
| `method.childReturnType` on a factory's `definition()` with the generated `@return array<string, mixed>` | app with Larastan or phpstan-laravel |

</details>

## What your config still owns

- The optional extensions, such as `larastan/larastan`, `symplify/phpstan-rules` and `hihaho/phpstan-rules`. Require them yourself: extension-installer loads them, and the preset configures the ones in the table above.
- Paths outside the defaults: `withAdditionalPaths()` adds to them, `withPaths()` replaces them, and `withExcludePaths()` excludes.
- Ignores that name your own classes, files or messages, and your baseline.
- Exceptions to the 100% type coverage, with `withParameters(['type_coverage' => [...]])`.
- The opt-in hihaho presets below.

## Changing a default

Remove a default with a `without*()` method. Each throws when nothing matches, so a stale line fails loudly:

```php
return Preset::app()
    ->withoutRules([Symplify\PHPStanRules\Rules\NoGlobalConstRule::class])
    ->withoutIncludes(['vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon'])
    ->withParameters([
        'cognitive_complexity' => ['function' => 30],
    ])
    ->build();
```

Turn off a hihaho namespace rule by replacing its value, for example `withParameters(['swallowedException' => ['namespaces' => []]], replace: true)`.

Replace a list the preset set, such as `routeFiles`, with `withParameters([...], replace: true)`. hihaho reads `routeFiles` relative to the working directory, so give absolute paths: `__DIR__ . '/routes/web.php'`.

`carbon-strict-mode` types Carbon's `create()` and `createFromFormat()` families as never null. That holds only while Carbon's strict mode stays on, which is its default, and no Carbon subclass sets `$createFromFormatFunction`. If your code calls `useStrictMode(false)` or sets `'strictMode' => false`, remove the include as shown above, or PHPStan misses real nulls.

## Opt-in hihaho rules

```php
return Preset::app()
    ->withIncludes([
        'vendor/hihaho/phpstan-rules/presets/artisan-pending-command.neon',
    ])
    ->build();
```

The other opt-in presets are `final-class-mocks`, `disallowed-str-limit` and `disallowed-file-responses`.

## Versioning

The major and minor version follow PHPStan: `2.4.x` requires `phpstan/phpstan: ~2.4.0`, so `composer update` moves the preset and PHPStan together. A patch release can add a default, an ignore or a detection, and its release notes list every change in which errors PHPStan reports. Removing a default waits for the next minor, because your `without*()` call for it would then throw. See [PUBLIC_API.md](PUBLIC_API.md).

## Testing

```bash
composer test
```

## License

MIT. See [LICENSE](LICENSE).
