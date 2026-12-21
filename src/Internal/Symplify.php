<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use SanderMuller\PhpstanPhpConfig\PHPStanConfig;
use Symplify\PHPStanRules\Rules\Complexity\ForbiddenArrayMethodCallRule;
use Symplify\PHPStanRules\Rules\Complexity\NoArrayMapWithArrayCallableRule;
use Symplify\PHPStanRules\Rules\Enum\RequireUniqueEnumConstantRule;
use Symplify\PHPStanRules\Rules\Explicit\NoMissingVariableDimFetchRule;
use Symplify\PHPStanRules\Rules\ForbiddenMultipleClassLikeInOneFileRule;
use Symplify\PHPStanRules\Rules\NoDynamicNameRule;
use Symplify\PHPStanRules\Rules\NoGlobalConstRule;
use Symplify\PHPStanRules\Rules\PHPUnit\PublicStaticDataProviderRule;
use Symplify\PHPStanRules\Rules\PreventParentMethodVisibilityOverrideRule;
use Symplify\PHPStanRules\Rules\StringFileAbsolutePathExistsRule;
use Symplify\PHPStanRules\Rules\UppercaseConstantRule;

/**
 * symplify/phpstan-rules: its rule sets off, and the hand-picked rules of the repo-init stubs.
 *
 * @internal
 */
final class Symplify
{
    public const string PACKAGE = 'symplify/phpstan-rules';

    /**
     * symplify/phpstan-rules turns these sets on by default. modern and collections need 14.19.
     */
    private const array SETS = [
        'naming', 'complexity', 'configurable', 'static', 'modern',
        'symfony', 'symfonyConfig', 'doctrine', 'collections', 'phpunit',
    ];

    private const array RULES = [
        StringFileAbsolutePathExistsRule::class,
        NoArrayMapWithArrayCallableRule::class,
        ForbiddenArrayMethodCallRule::class,
        ForbiddenMultipleClassLikeInOneFileRule::class,
        NoDynamicNameRule::class,
        NoGlobalConstRule::class,
        PreventParentMethodVisibilityOverrideRule::class,
        RequireUniqueEnumConstantRule::class,
        UppercaseConstantRule::class,
        PublicStaticDataProviderRule::class,
        NoMissingVariableDimFetchRule::class,
    ];

    public static function apply(PHPStanConfig $config, Context $context): void
    {
        if (! $context->loads(self::PACKAGE)) {
            return;
        }

        $config
            ->withParameters(['symplify' => array_fill_keys(self::SETS, false)])
            ->withRules(self::RULES)
            // NoDynamicNameRule fires on the dynamic dispatch that test helpers use.
            ->withIgnoredError(identifier: 'symplify.noDynamicName', paths: ['tests/*'], reportUnmatched: false);
    }
}
