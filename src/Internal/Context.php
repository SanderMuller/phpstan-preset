<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

/**
 * What the preset knows about the project it configures.
 *
 * @internal
 */
final readonly class Context
{
    public function __construct(
        public Profile $profile,
        public string $root,
        public ComposerProject $project,
        public LoadedExtensions $extensions,
    ) {}

    public function isApp(): bool
    {
        return $this->profile === Profile::App;
    }

    public function loads(string $package): bool
    {
        return $this->extensions->has($package);
    }

    public function exists(string $relativePath): bool
    {
        return file_exists($this->root . '/' . $relativePath);
    }

    /**
     * The namespaces that the project's composer.json maps in autoload.psr-4, such as "Acme\Greeting\".
     *
     * @return list<string>
     */
    public function ownNamespaces(): array
    {
        $json = is_file($this->root . '/composer.json') ? file_get_contents($this->root . '/composer.json') : false;
        $composer = is_string($json) ? json_decode($json, associative: true) : null;
        $autoload = is_array($composer) && is_array($composer['autoload'] ?? null) ? $composer['autoload'] : [];
        $psr4 = is_array($autoload['psr-4'] ?? null) ? $autoload['psr-4'] : [];

        return array_values(array_filter(array_keys($psr4), static fn (int|string $namespace): bool => is_string($namespace) && $namespace !== ''));
    }
}
