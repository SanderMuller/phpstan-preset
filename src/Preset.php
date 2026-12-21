<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset;

use SanderMuller\PhpstanPhpConfig\PHPStanConfig;
use SanderMuller\PhpstanPreset\Internal\ComposerProject;
use SanderMuller\PhpstanPreset\Internal\LoadedExtensions;
use SanderMuller\PhpstanPreset\Internal\PresetFactory;
use SanderMuller\PhpstanPreset\Internal\Profile;

/**
 * Entry point: each factory method returns a PHPStanConfig that already holds the shared setup.
 *
 * Add your own paths, ignores and overrides, then return ->build() from phpstan.php. Remove a
 * preset default with the without*() methods.
 */
final class Preset
{
    /**
     * The preset for Laravel applications.
     *
     * @param ?string $projectRoot defaults to the root of the Composer project that installed this package
     */
    public static function app(?string $projectRoot = null): PHPStanConfig
    {
        $project = ComposerProject::current();

        return PresetFactory::build(Profile::App, $project, LoadedExtensions::current($project), $projectRoot);
    }

    /**
     * The preset for Composer packages.
     *
     * @param ?string $projectRoot defaults to the root of the Composer project that installed this package
     */
    public static function package(?string $projectRoot = null): PHPStanConfig
    {
        $project = ComposerProject::current();

        return PresetFactory::build(Profile::Package, $project, LoadedExtensions::current($project), $projectRoot);
    }
}
