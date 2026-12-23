<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

/**
 * @internal
 */
enum Profile
{
    case App;
    case Package;

    /**
     * The paths to analyse, each only when it exists. These follow the repo-init stubs.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        return match ($this) {
            self::App => ['.config', 'app', 'bootstrap', 'config', 'database', 'routes', 'tests'],
            self::Package => ['src', 'tests', 'workbench'],
        };
    }

    /**
     * Derived state: analysing it gives noise, not findings.
     *
     * @return list<string>
     */
    public function excludePaths(): array
    {
        return match ($this) {
            self::App => ['bootstrap/cache', '.cache'],
            self::Package => [],
        };
    }
}
