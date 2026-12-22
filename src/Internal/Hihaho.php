<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SanderMuller\PhpstanPhpConfig\PHPStanConfig;
use SplFileInfo;

/**
 * hihaho/phpstan-rules: two presets on by default, and for apps the named-argument manifest, the
 * route parameters its return-type extension reads and the rules that need the app's namespace.
 * Every file is included only when the installed version has it.
 *
 * @internal
 */
final class Hihaho
{
    public const string PACKAGE = 'hihaho/phpstan-rules';

    private const string APP_NAMESPACE = 'App';

    /**
     * Route files that register no HTTP routes.
     */
    private const array NON_HTTP_ROUTE_FILES = ['routes/console.php', 'routes/channels.php'];

    public static function apply(PHPStanConfig $config, Context $context): void
    {
        $package = $context->loads(self::PACKAGE) ? $context->project->installPath(self::PACKAGE) : null;

        if ($package === null) {
            return;
        }

        $includes = [];

        // Needs Mockery 1.6.13 or later; the package's conflict rule keeps it there.
        if ($context->project->isInstalled('mockery/mockery')) {
            $includes[] = $package . '/presets/facade-spy.neon';
        }

        // Correct while Carbon's strict mode stays on, its default (see the README).
        if ($context->project->isInstalled('nesbot/carbon')) {
            $includes[] = $package . '/presets/carbon-strict-mode.neon';
        }

        $config->withIncludes(array_values(array_filter($includes, is_file(...))));

        if ($context->isApp()) {
            self::app($config, $context, $package);
        }
    }

    private static function app(PHPStanConfig $config, Context $context, string $package): void
    {
        $manifest = $package . '/named-argument-manifest.neon';

        // hihaho/rector-rules reads the manifest. Its default namespaces fit an app.
        if ($context->project->isInstalled('hihaho/rector-rules') && is_file($manifest)) {
            $config
                ->withIncludes([$manifest])
                ->withParameters(['namedArgumentManifest' => ['outputPath' => $context->root . '/.config/named-arguments-manifest.json']]);
        }

        $routeFiles = self::routeFiles($context);

        if ($routeFiles !== []) {
            // hihaho checks each with is_file() from the working directory, so the paths are absolute.
            $config->withParameters(['routeFiles' => $routeFiles]);
        }

        $providers = self::providers($context);

        if ($providers !== []) {
            // hihaho reads no binding from a provider that declares none, so every provider is safe.
            $config->withParameters(['routeBindingProviders' => $providers]);
        }

        self::namespaceRules($config, $context);
    }

    /**
     * These rules report nothing until they get a namespace.
     */
    private static function namespaceRules(PHPStanConfig $config, Context $context): void
    {
        if (! in_array(self::APP_NAMESPACE . '\\', $context->ownNamespaces(), strict: true)) {
            return;
        }

        $namespaces = ['namespaces' => [self::APP_NAMESPACE]];
        $config->withParameters(['swallowedException' => $namespaces, 'unescapedHtml' => $namespaces]);

        if ($context->project->isInstalled('livewire/livewire')) {
            $config->withParameters(['unlockedLivewireIdProperty' => $namespaces]);
        }
    }

    /**
     * @return list<string>
     */
    private static function routeFiles(Context $context): array
    {
        $directory = $context->root . '/routes';

        if (! is_dir($directory)) {
            return [];
        }

        $skipped = array_map(static fn (string $file): string => $context->root . '/' . $file, self::NON_HTTP_ROUTE_FILES);
        $files = [];
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

        foreach ($items as $item) {
            assert($item instanceof SplFileInfo);

            if ($item->isFile() && $item->getExtension() === 'php' && ! in_array($item->getPathname(), $skipped, strict: true)) {
                $files[] = $item->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /**
     * @return list<string>
     */
    private static function providers(Context $context): array
    {
        $files = glob($context->root . '/app/Providers/*.php');
        $providers = array_map(static fn (string $file): string => 'App\Providers\\' . basename($file, '.php'), $files === false ? [] : $files);
        sort($providers);

        return $providers;
    }
}
