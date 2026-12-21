<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use PHPStan\ExtensionInstaller\GeneratedConfig;
use RuntimeException;

/**
 * The PHPStan extensions that phpstan/extension-installer loads. An installed extension can be
 * on the installer's ignore list, and then its parameters do not exist: setting one would fail
 * the run. So the preset reads this list, not the installed packages.
 *
 * @internal
 */
final readonly class LoadedExtensions
{
    /**
     * @param list<string> $packages
     */
    private function __construct(
        private array $packages,
    ) {}

    public static function current(ComposerProject $project): self
    {
        // The installer's generated class is the only record of what it loads.
        // @phpstan-ignore classConstant.internalClass, phpstanApi.classConstant
        return self::from(array_keys(GeneratedConfig::EXTENSIONS), $project);
    }

    /**
     * extension-installer ships GeneratedConfig as a stub with no extensions and replaces it when
     * its plugin runs. The preset requires several extensions, so an empty list means the plugin
     * never ran. The root package never counts: a repo that is itself an extension must not
     * configure itself.
     *
     * @param array<int|string> $packages
     */
    public static function from(array $packages, ComposerProject $project): self
    {
        if ($packages === []) {
            throw new RuntimeException(
                'phpstan/extension-installer has not loaded any extension. Allow its plugin in composer.json '
                . '(config.allow-plugins.phpstan/extension-installer: true), then run composer install again.',
            );
        }

        $packages = array_filter($packages, is_string(...));

        return new self(array_values(array_filter($packages, static fn (string $package): bool => $package !== $project->rootName)));
    }

    public function has(string $package): bool
    {
        return in_array($package, $this->packages, strict: true);
    }
}
