<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use SanderMuller\PhpstanPhpConfig\PHPStanConfig;

/**
 * pestphp/pest-plugin-phpstan: where it looks for Pest.php.
 *
 * @internal
 */
final class PestPlugin
{
    public const string PACKAGE = 'pestphp/pest-plugin-phpstan';

    /**
     * By default the plugin searches the whole project root and skips only vendor, node_modules and
     * .git. So it also reads every checkout under .claude/worktrees, in each PHPStan process.
     */
    public static function apply(PHPStanConfig $config, Context $context): void
    {
        $package = $context->loads(self::PACKAGE) ? $context->project->installPath(self::PACKAGE) : null;

        if ($package === null || ! $context->exists('tests') || ! self::knowsConfigPaths($package)) {
            return;
        }

        $config->withParameters(['pest' => ['configPaths' => [$context->root . '/tests']]]);
    }

    /**
     * The parameter exists since 5.3, and PHPStan refuses a parameter that no extension declares.
     */
    private static function knowsConfigPaths(string $package): bool
    {
        $extension = $package . '/extension.neon';

        return is_file($extension) && str_contains((string) file_get_contents($extension), 'configPaths');
    }
}
