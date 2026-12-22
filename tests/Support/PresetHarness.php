<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Tests\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SanderMuller\PhpstanPreset\Internal\ComposerProject;
use SanderMuller\PhpstanPreset\Internal\LoadedExtensions;
use SanderMuller\PhpstanPreset\Internal\PresetFactory;
use SanderMuller\PhpstanPreset\Internal\Profile;
use SplFileInfo;

/**
 * Builds presets against a fake Composer project in a temporary root.
 */
final class PresetHarness
{
    /**
     * The extensions this package requires: a repo that installs the preset loads them.
     */
    public const array REQUIRED_STACK = [
        'phpstan/phpstan-strict-rules',
        'phpstan/phpstan-deprecation-rules',
        'phpstan/phpstan-mockery',
        'phpstan/phpstan-phpunit',
        'tomasvotruba/type-coverage',
        'tomasvotruba/cognitive-complexity',
        'spaze/phpstan-disallowed-calls',
    ];

    public static function temporaryRoot(): string
    {
        $directory = sys_get_temp_dir() . '/phpstan-preset-tests/' . bin2hex(random_bytes(6));
        mkdir($directory, recursive: true);

        return (string) realpath($directory);
    }

    public static function remove(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            assert($item instanceof SplFileInfo);
            // A symlink, such as a fixture's vendor link, goes without following it.
            $item->isDir() && ! $item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($directory);
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public static function parameters(array $config): array
    {
        $parameters = $config['parameters'] ?? [];
        assert(is_array($parameters));

        return array_filter($parameters, is_string(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * @param array<string, mixed> $config
     * @return list<string>
     */
    public static function includes(array $config): array
    {
        $includes = $config['includes'] ?? [];
        assert(is_array($includes));

        return array_values(array_filter($includes, is_string(...)));
    }

    /**
     * @param array<string, mixed> $config
     * @return list<array<mixed>>
     */
    public static function ignores(array $config): array
    {
        $ignores = self::parameters($config)['ignoreErrors'] ?? [];
        assert(is_array($ignores));

        return array_values(array_filter($ignores, is_array(...)));
    }

    /**
     * @param array<string, mixed> $config
     * @return list<string>
     */
    public static function ignoredIdentifiers(array $config): array
    {
        return array_values(array_filter(array_column(self::ignores($config), 'identifier'), is_string(...)));
    }

    /**
     * Creates the given files, with empty content, under the root.
     */
    public static function touch(string $root, string ...$files): void
    {
        foreach ($files as $file) {
            $path = $root . '/' . $file;

            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), recursive: true);
            }

            file_put_contents($path, '');
        }
    }

    /**
     * Each installed package gets a vendor directory under the root, so its install path exists.
     *
     * @param list<string> $installed
     */
    public static function project(string $root, array $installed, string $name = 'acme/project'): ComposerProject
    {
        $versions = [$name => ['version' => '1.0.0.0', 'install_path' => $root]];

        foreach ($installed as $package) {
            $path = $root . '/vendor/' . $package;

            if (! is_dir($path)) {
                mkdir($path, recursive: true);
            }

            $versions[$package] = ['version' => '2.0.0.0', 'install_path' => $path];
        }

        return new ComposerProject($name, $root, $versions);
    }

    /**
     * Builds the preset as Preset::app() or Preset::package() does. Every loaded extension counts
     * as installed too; $installed adds packages that are installed but not loaded.
     *
     * @param list<string> $loaded
     * @param list<string> $installed
     * @return array<string, mixed>
     */
    public static function config(
        Profile $profile,
        string $root,
        array $loaded = self::REQUIRED_STACK,
        array $installed = [],
        string $name = 'acme/project',
    ): array {
        $project = self::project($root, array_values(array_unique([...$loaded, ...$installed])), $name);

        return PresetFactory::build($profile, $project, LoadedExtensions::from($loaded, $project))->toArray();
    }
}
