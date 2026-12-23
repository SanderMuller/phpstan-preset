<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use SanderMuller\PhpstanPhpConfig\PHPStanConfig;

/**
 * The extensions this package requires. Each is still configured only when it is loaded, because
 * a repo can tell phpstan/extension-installer to ignore one.
 *
 * @internal
 */
final class RequiredStack
{
    /**
     * extension-installer loads only spaze's extension.neon; these sets are includes of their own.
     */
    private const array DISALLOWED_CALL_SETS = [
        'disallowed-dangerous-calls.neon',
        'disallowed-execution-calls.neon',
        'disallowed-insecure-calls.neon',
    ];

    public static function apply(PHPStanConfig $config, Context $context): void
    {
        if ($context->loads('phpstan/phpstan-strict-rules')) {
            $config->withParameters(['strictRules' => ['allRules' => true]]);
        }

        if ($context->loads('tomasvotruba/type-coverage')) {
            // type-coverage 2.3 and later bundles type-perfect. No "declare" key: it is a no-op.
            // narrow_param is off on purpose.
            $config->withParameters([
                'type_coverage' => ['return' => 100, 'param' => 100, 'property' => 100, 'constant' => 100],
                'type_perfect' => [
                    'null_over_false' => true,
                    'narrow_return' => true,
                    'no_param_type_removal' => true,
                    'no_isset_on_object' => true,
                    'no_empty_on_object' => true,
                ],
            ]);
        }

        if ($context->loads('tomasvotruba/cognitive-complexity')) {
            $config->withParameters(['cognitive_complexity' => ['class' => 80, 'function' => 20]]);
        }

        $disallowedCalls = $context->loads('spaze/phpstan-disallowed-calls')
            ? $context->project->installPath('spaze/phpstan-disallowed-calls')
            : null;

        if ($disallowedCalls !== null) {
            $config->withIncludes(array_map(
                static fn (string $set): string => $disallowedCalls . '/' . $set,
                self::DISALLOWED_CALL_SETS,
            ));
        }
    }
}
