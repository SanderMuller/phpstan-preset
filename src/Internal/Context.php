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
}
