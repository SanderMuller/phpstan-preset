<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use RuntimeException;
use SanderMuller\PhpstanPhpConfig\PHPStanConfig;

/**
 * Builds a preset. Preset is the public wrapper; this class takes the Composer project and the
 * loaded extensions as arguments, so tests can control detection.
 *
 * @internal
 */
final class PresetFactory
{
    public static function build(
        Profile $profile,
        ComposerProject $project,
        LoadedExtensions $extensions,
        ?string $projectRoot = null,
    ): PHPStanConfig {
        $root = self::root($projectRoot ?? $project->rootPath);
        $context = new Context($profile, $root, $project, $extensions);
        $config = PHPStanConfig::configure($root);

        Base::apply($config, $context);
        PackageTests::apply($config, $context);
        RequiredStack::apply($config, $context);
        PestPlugin::apply($config, $context);
        Symplify::apply($config, $context);
        Laravel::apply($config, $context);
        Hihaho::apply($config, $context);

        return $config;
    }

    private static function root(string $path): string
    {
        $resolved = realpath($path);

        if ($resolved === false || ! is_dir($resolved)) {
            throw new RuntimeException(sprintf('The project root "%s" is not a directory.', $path));
        }

        return $resolved;
    }
}
