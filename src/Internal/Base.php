<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use SanderMuller\PhpstanPhpConfig\PHPStanConfig;

/**
 * The settings every profile gets, whatever extensions are loaded.
 *
 * @internal
 */
final class Base
{
    public static function apply(PHPStanConfig $config, Context $context): void
    {
        $config
            ->withTmpDir('.cache/phpstan')
            ->withLevel('max')
            ->withBleedingEdge()
            ->withBaseline()
            ->withParameters([
                'editorUrl' => 'phpstorm://open?file=%%file%%&line=%%line%%',
                'treatPhpDocTypesAsCertain' => false,
                // Off at every level, and phpstan-strict-rules does not set them.
                'checkTooWideReturnTypesInProtectedAndPublicMethods' => true,
                'checkTooWideParameterOutInProtectedAndPublicMethods' => true,
                'checkTooWideThrowTypesInProtectedAndPublicMethods' => true,
                'reportAlwaysTrueInLastCondition' => true,
                'reportAnyTypeWideningInVarTag' => true,
            ])
            ->withIgnoredError(identifier: 'trait.unused', reportUnmatched: false)
            // Pest's expectation API is marked @internal, but it is the API that tests use.
            ->withIgnoredError(identifier: 'method.internalClass', paths: ['tests/*'], reportUnmatched: false);

        $paths = array_values(array_filter($context->profile->paths(), $context->exists(...)));

        if ($paths !== []) {
            $config->withPaths($paths);
        }

        $excludePaths = array_values(array_filter($context->profile->excludePaths(), $context->exists(...)));

        if ($excludePaths !== []) {
            $config->withExcludePaths($excludePaths);
        }

        if ($context->isApp()) {
            $config
                // No other project uses an app's code, so PHPStan can report more of it.
                ->withParameters(['projectType' => 'closed'])
                // A test may assert a value PHPStan already knows, such as the skeleton's assertTrue(true).
                ->withIgnoredError(identifier: 'staticMethod.alreadyNarrowedType', paths: ['tests/*'], reportUnmatched: false)
                ->withIgnoredError(identifier: 'method.alreadyNarrowedType', paths: ['tests/*'], reportUnmatched: false);
        }
    }
}
