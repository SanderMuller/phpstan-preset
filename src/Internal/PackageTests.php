<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use SanderMuller\PhpstanPhpConfig\PHPStanConfig;

/**
 * Ignores in a package's tests for what a test does on purpose, and nothing else.
 *
 * @internal
 */
final class PackageTests
{
    public static function apply(PHPStanConfig $config, Context $context): void
    {
        if ($context->isApp()) {
            return;
        }

        $namespaces = $context->ownNamespaces();

        if ($namespaces !== []) {
            // Pest test files have no namespace, so PHPStan counts a test that uses the package's own
            // @internal API as outside its root namespace. Only the package's own namespaces match:
            // a test that uses another package's internal API is still reported.
            $quoted = array_map(static fn (string $namespace): string => preg_quote($namespace, '#'), $namespaces);

            $config->withIgnoredError(
                message: '#\binternal (?:class|enum|interface|trait|method|static method|property|constant|function) (?:' . implode('|', $quoted) . ')#',
                paths: ['tests/*'],
                reportUnmatched: false,
            );
        }

        if ($context->project->isInstalled('orchestra/testbench')) {
            // Testbench types $this->app as Application|null; it is set once a test runs.
            $config->withIgnoredError(
                identifier: 'method.nonObject',
                message: '#^Cannot call method \w+\(\) on Illuminate\\\\Foundation\\\\Application\|null\.$#',
                paths: ['tests/*'],
                reportUnmatched: false,
            );
        }
    }
}
