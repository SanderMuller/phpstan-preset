<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use Composer\InstalledVersions;
use RuntimeException;

/**
 * The Composer installation of the project that runs PHPStan. Ported from sandermuller/rector-preset.
 *
 * One process can hold several Composer installations, so this class picks the one that contains
 * this package instead of asking InstalledVersions about the root package.
 *
 * @internal
 */
final readonly class ComposerProject
{
    public const string PACKAGE_NAME = 'sandermuller/phpstan-preset';

    /**
     * @param array<string, mixed> $versions package name => version data, root package included
     */
    public function __construct(
        public string $rootName,
        public string $rootPath,
        private array $versions,
    ) {}

    public static function current(): self
    {
        foreach (InstalledVersions::getAllRawData() as $installation) {
            $root = $installation['root'];

            if ($root['name'] === self::PACKAGE_NAME || isset($installation['versions'][self::PACKAGE_NAME])) {
                return new self($root['name'], $root['install_path'], $installation['versions']);
            }
        }

        throw new RuntimeException(sprintf('No Composer installation contains "%s".', self::PACKAGE_NAME));
    }

    /**
     * Whether a dependency is installed. The root package never counts.
     */
    public function isInstalled(string $package): bool
    {
        if ($package === $this->rootName) {
            return false;
        }

        $data = $this->versions[$package] ?? null;

        // A package that is only replaced or provided by another one has no install of its own.
        return is_array($data) && (isset($data['version']) || isset($data['install_path']));
    }

    /**
     * The real install path of a dependency, or null when it is not installed.
     */
    public function installPath(string $package): ?string
    {
        if (! $this->isInstalled($package)) {
            return null;
        }

        $data = $this->versions[$package] ?? null;
        $path = is_array($data) ? $data['install_path'] ?? null : null;
        $real = is_string($path) ? realpath($path) : false;

        return $real === false ? null : $real;
    }
}
