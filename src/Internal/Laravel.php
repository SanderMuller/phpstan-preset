<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Internal;

use Illuminate\Database\Eloquent\Builder as EloquentQueryBuilder;
use Illuminate\Database\Eloquent\Model;
use SanderMuller\PhpstanPhpConfig\PHPStanConfig;

/**
 * The parameters of Larastan and of calebdw/phpstan-laravel, and the fixes for Laravel false
 * positives that have no project name in them.
 *
 * @internal
 */
final class Laravel
{
    public const string LARASTAN = 'larastan/larastan';

    /**
     * A fork of Larastan with parameters of its own.
     */
    public const string PHPSTAN_LARAVEL = 'calebdw/phpstan-laravel';

    /**
     * Larastan declares Eloquent builder methods as static, and Larastan 3.12 also reports the
     * methods the builder forwards to the query builder and Request macros such as validate().
     * strict-rules then flags every normal instance call (RivalByte, productaivideo).
     */
    public const string DYNAMIC_CALL_MESSAGE = <<<'REGEX'
        #^Dynamic call to static method Illuminate\\(Database\\Eloquent\\Builder|Http\\Request)\b#
        REGEX;

    /**
     * env() can return a bool, and the skeleton's config/filesystems.php passes APP_URL to rtrim().
     */
    public const string APP_URL_MESSAGE = '#^Parameter \#1 \$string of function rtrim expects string, bool\|string given\.$#';

    /**
     * `make:factory` writes `@return array<string, mixed>`, and both extensions type the parent with
     * the model's property names. Only that docblock is ignored, not another return type.
     */
    public const string FACTORY_DEFINITION_MESSAGE = <<<'REGEX'
        #^Return type \(array<string, mixed>\) of method .+::definition\(\) should be compatible with return type \(array<model property of .+, mixed>\) of method Illuminate\\Database\\Eloquent\\Factories\\Factory<.+>::definition\(\)$#
        REGEX;

    /**
     * project-boost-laravel marks its renderer @internal, but an app that renders `.blade.php`
     * skills has to register it in .config/boost.php (dipcatch, hihaho).
     */
    public const string BLADE_RENDERER_MESSAGE = <<<'REGEX'
        #^Instantiation of internal class SanderMuller\\ProjectBoostLaravel\\Rendering\\BladeRenderer\.$#
        REGEX;

    /**
     * The skeleton's config files call array_filter() without a callback (catalog-tagging).
     */
    private const array SKELETON_CONFIG_FILES = ['config/app.php', 'config/database.php'];

    public static function apply(PHPStanConfig $config, Context $context): void
    {
        self::skeletonConfig($config, $context);
        self::skeletonTypes($config, $context);

        if ($context->isApp() && $context->exists('.config/boost.php')) {
            $config->withIgnoredError(identifier: 'new.internalClass', message: self::BLADE_RENDERER_MESSAGE, paths: ['.config/boost.php'], reportUnmatched: false);
        }

        if ($context->isApp() && $context->loads(self::PHPSTAN_LARAVEL)) {
            $config->withParameters(['laravel' => [
                'modelPropertyType' => true,
                // Macros on these are called statically too, such as User::someMacro().
                'staticMacroClasses' => [Model::class, EloquentQueryBuilder::class],
                'rules' => ['modelMake' => false],
            ]]);
        }

        if (! $context->loads(self::LARASTAN)) {
            return;
        }

        if ($context->isApp()) {
            $config->withParameters([
                'noEnvCallsOutsideOfConfig' => true,
                'checkModelProperties' => true,
                'checkModelAppends' => true,
                'checkOctaneCompatibility' => false,
                'checkConfigTypes' => true,
                'noModelMake' => false,
            ]);
        }

        // Larastan can leave LARAVEL_VERSION undefined and then crash (larastan#2480).
        $config->withBootstrapFiles([dirname(__DIR__, 2) . '/resources/phpstan-bootstrap.php']);

        if ($context->loads('phpstan/phpstan-strict-rules')) {
            $config->withIgnoredError(identifier: 'staticMethod.dynamicCall', message: self::DYNAMIC_CALL_MESSAGE, reportUnmatched: false);
        }
    }

    private static function skeletonConfig(PHPStanConfig $config, Context $context): void
    {
        if (! $context->isApp() || ! $context->loads('phpstan/phpstan-strict-rules') || ! $context->project->isInstalled('laravel/framework')) {
            return;
        }

        $files = array_values(array_filter(self::SKELETON_CONFIG_FILES, $context->exists(...)));

        if ($files !== []) {
            $config->withIgnoredError(identifier: 'arrayFilter.strict', paths: $files, reportUnmatched: false);
        }
    }

    /**
     * Larastan and phpstan-laravel type env() and the factories; without them PHPStan reports neither.
     */
    private static function skeletonTypes(PHPStanConfig $config, Context $context): void
    {
        if (! $context->isApp() || (! $context->loads(self::LARASTAN) && ! $context->loads(self::PHPSTAN_LARAVEL))) {
            return;
        }

        if ($context->exists('config/filesystems.php')) {
            $config->withIgnoredError(identifier: 'argument.type', message: self::APP_URL_MESSAGE, paths: ['config/filesystems.php'], reportUnmatched: false);
        }

        if ($context->exists('database/factories')) {
            $config->withIgnoredError(identifier: 'method.childReturnType', message: self::FACTORY_DEFINITION_MESSAGE, paths: ['database/factories'], reportUnmatched: false);
        }
    }
}
