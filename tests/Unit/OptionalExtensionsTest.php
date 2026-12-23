<?php declare(strict_types=1);

use Illuminate\Database\Eloquent\Builder as EloquentQueryBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use SanderMuller\PhpstanPreset\Internal\Laravel;
use SanderMuller\PhpstanPreset\Internal\LoadedExtensions;
use SanderMuller\PhpstanPreset\Internal\PresetFactory;
use SanderMuller\PhpstanPreset\Internal\Profile;
use SanderMuller\PhpstanPreset\Tests\Support\PresetHarness;
use Symfony\Component\Process\Process;
use Symplify\PHPStanRules\Rules\NoGlobalConstRule;

beforeEach(function (): void {
    $this->root = PresetHarness::temporaryRoot();
});

afterEach(function (): void {
    PresetHarness::remove($this->root);
});

/**
 * @param list<string> $extra extensions loaded on top of the required stack
 * @param list<string> $installed
 * @return array<string, mixed>
 */
function presetWith(Profile $profile, string $root, array $extra = [], array $installed = []): array
{
    return PresetHarness::config($profile, $root, [...PresetHarness::REQUIRED_STACK, ...$extra], $installed);
}

/**
 * Runs PHP code in a fresh process, so constants defined there do not leak into the tests.
 */
function runPhp(string $code): string
{
    $process = new Process([PHP_BINARY, '-r', $code]);
    $process->mustRun();

    return $process->getOutput();
}

describe('symplify/phpstan-rules', function (): void {
    it('turns every set off, adds the hand-picked rules and ignores dynamic names in tests', function (Profile $profile): void {
        $config = presetWith($profile, $this->root, ['symplify/phpstan-rules']);

        expect(PresetHarness::parameters($config)['symplify'])->toBe([
            'naming' => false, 'complexity' => false, 'configurable' => false, 'static' => false, 'modern' => false,
            'symfony' => false, 'symfonyConfig' => false, 'doctrine' => false, 'collections' => false, 'phpunit' => false,
        ])->and($config['rules'] ?? null)->toHaveCount(11)->toContain(NoGlobalConstRule::class)
            ->and(PresetHarness::ignores($config))->toContain(['identifier' => 'symplify.noDynamicName', 'paths' => [$this->root . '/tests/*'], 'reportUnmatched' => false]);
    })->with([Profile::App, Profile::Package]);

    it('sets nothing when symplify is not loaded', function (): void {
        $config = presetWith(Profile::App, $this->root, installed: ['symplify/phpstan-rules']);

        expect(PresetHarness::parameters($config))->not->toHaveKey('symplify')
            ->and($config)->not->toHaveKey('rules');
    });

    it('lets a repo remove one of the rules', function (): void {
        $project = PresetHarness::project($this->root, [...PresetHarness::REQUIRED_STACK, 'symplify/phpstan-rules']);
        $config = PresetFactory::build(Profile::App, $project, LoadedExtensions::from([...PresetHarness::REQUIRED_STACK, 'symplify/phpstan-rules'], $project))
            ->withoutRules([NoGlobalConstRule::class])
            ->toArray();

        expect($config['rules'] ?? null)->toHaveCount(10)->not->toContain(NoGlobalConstRule::class);
    });
});

describe('pestphp/pest-plugin-phpstan', function (): void {
    beforeEach(function (): void {
        PresetHarness::touch($this->root, 'vendor/pestphp/pest-plugin-phpstan/extension.neon', 'tests/Pest.php');
        file_put_contents($this->root . '/vendor/pestphp/pest-plugin-phpstan/extension.neon', "parameters:\n    pest:\n        configPaths: null\n");
    });

    it('limits the search for Pest.php to tests', function (Profile $profile): void {
        expect(PresetHarness::parameters(presetWith($profile, $this->root, ['pestphp/pest-plugin-phpstan'])))
            ->toHaveKey('pest', ['configPaths' => [$this->root . '/tests']]);
    })->with([Profile::App, Profile::Package]);

    it('lets a repo add another folder', function (): void {
        $loaded = [...PresetHarness::REQUIRED_STACK, 'pestphp/pest-plugin-phpstan'];
        $project = PresetHarness::project($this->root, $loaded);
        $config = PresetFactory::build(Profile::App, $project, LoadedExtensions::from($loaded, $project))
            ->withParameters(['pest' => ['configPaths' => ['packages/api/tests']]])
            ->toArray();

        expect(PresetHarness::parameters($config))->toHaveKey('pest', ['configPaths' => [$this->root . '/tests', 'packages/api/tests']]);
    });

    it('sets nothing when the plugin is not loaded', function (): void {
        expect(PresetHarness::parameters(presetWith(Profile::App, $this->root, installed: ['pestphp/pest-plugin-phpstan'])))->not->toHaveKey('pest');
    });

    it('sets nothing for a plugin version without the parameter', function (): void {
        file_put_contents($this->root . '/vendor/pestphp/pest-plugin-phpstan/extension.neon', "parameters:\n    scanDirectories:\n        - src\n");

        expect(PresetHarness::parameters(presetWith(Profile::App, $this->root, ['pestphp/pest-plugin-phpstan'])))->not->toHaveKey('pest');
    });

    it('sets nothing without a tests folder', function (): void {
        unlink($this->root . '/tests/Pest.php');
        rmdir($this->root . '/tests');

        expect(PresetHarness::parameters(presetWith(Profile::App, $this->root, ['pestphp/pest-plugin-phpstan'])))->not->toHaveKey('pest');
    });
});

it("ignores the internal Blade renderer in an app's boost config only", function (): void {
    $ignore = [
        'identifier' => 'new.internalClass',
        'message' => Laravel::BLADE_RENDERER_MESSAGE,
        'paths' => [$this->root . '/.config/boost.php'],
        'reportUnmatched' => false,
    ];

    expect(PresetHarness::ignores(presetWith(Profile::App, $this->root)))->not->toContain($ignore);

    PresetHarness::touch($this->root, '.config/boost.php');

    expect(PresetHarness::ignores(presetWith(Profile::App, $this->root)))->toContain($ignore)
        ->and(PresetHarness::ignores(presetWith(Profile::Package, $this->root)))->not->toContain($ignore);
});

describe('larastan/larastan', function (): void {
    it('sets the Larastan parameters for an app', function (): void {
        expect(PresetHarness::parameters(presetWith(Profile::App, $this->root, ['larastan/larastan'])))->toMatchArray([
            'noEnvCallsOutsideOfConfig' => true,
            'checkModelProperties' => true,
            'checkModelAppends' => true,
            'checkOctaneCompatibility' => false,
            'checkConfigTypes' => true,
            'noModelMake' => false,
        ]);
    });

    it('sets no Larastan parameter for a package', function (): void {
        expect(PresetHarness::parameters(presetWith(Profile::Package, $this->root, ['larastan/larastan'])))
            ->not->toHaveKey('checkModelProperties')
            ->not->toHaveKey('checkConfigTypes');
    });

    it('adds the LARAVEL_VERSION bootstrap file for both profiles', function (Profile $profile): void {
        expect(PresetHarness::parameters(presetWith($profile, $this->root, ['larastan/larastan']))['bootstrapFiles'])
            ->toBe([realpath(dirname(__DIR__, 2) . '/resources/phpstan-bootstrap.php')]);
    })->with([Profile::App, Profile::Package]);

    it('ignores the dynamic calls to Eloquent builder and Request methods', function (Profile $profile): void {
        expect(PresetHarness::ignores(presetWith($profile, $this->root, ['larastan/larastan'])))->toContain(
            ['identifier' => 'staticMethod.dynamicCall', 'message' => Laravel::DYNAMIC_CALL_MESSAGE, 'reportUnmatched' => false],
        );
    })->with([Profile::App, Profile::Package]);

    it('adds the dynamic-call ignore only with strict-rules, which reports the error', function (): void {
        $loaded = array_values(array_diff([...PresetHarness::REQUIRED_STACK, 'larastan/larastan'], ['phpstan/phpstan-strict-rules']));

        expect(PresetHarness::ignoredIdentifiers(PresetHarness::config(Profile::App, $this->root, $loaded)))
            ->not->toContain('staticMethod.dynamicCall');
    });

    it('sets nothing for Larastan when it is not loaded', function (): void {
        $config = presetWith(Profile::App, $this->root, installed: ['larastan/larastan']);

        expect(PresetHarness::parameters($config))->not->toHaveKey('bootstrapFiles')->not->toHaveKey('checkModelProperties')
            ->and(PresetHarness::ignoredIdentifiers($config))->not->toContain('staticMethod.dynamicCall');
    });

    it('defines LARAVEL_VERSION from the framework when it is missing', function (): void {
        $script = sprintf(
            'require %s; require %s; echo LARAVEL_VERSION === ' . Application::class . '::VERSION ? "ok" : "wrong";',
            var_export(dirname(__DIR__, 2) . '/vendor/autoload.php', true),
            var_export(dirname(__DIR__, 2) . '/resources/phpstan-bootstrap.php', true),
        );

        expect(runPhp($script))->toBe('ok');
    });

    it('keeps a LARAVEL_VERSION that Larastan already defined', function (): void {
        $script = sprintf(
            'define("LARAVEL_VERSION", "1.2.3"); require %s; require %s; echo LARAVEL_VERSION;',
            var_export(dirname(__DIR__, 2) . '/vendor/autoload.php', true),
            var_export(dirname(__DIR__, 2) . '/resources/phpstan-bootstrap.php', true),
        );

        expect(runPhp($script))->toBe('1.2.3');
    });
});

describe('calebdw/phpstan-laravel', function (): void {
    it('sets its model and macro parameters for an app', function (): void {
        expect(PresetHarness::parameters(presetWith(Profile::App, $this->root, ['calebdw/phpstan-laravel']))['laravel'])
            ->toBe(['modelPropertyType' => true, 'staticMacroClasses' => [Model::class, EloquentQueryBuilder::class], 'rules' => ['modelMake' => false]]);
    });

    it('sets nothing for a package, or when it is not loaded', function (Profile $profile, bool $loaded): void {
        $config = presetWith($profile, $this->root, $loaded ? ['calebdw/phpstan-laravel'] : [], ['calebdw/phpstan-laravel']);

        expect(PresetHarness::parameters($config))->not->toHaveKey('laravel');
    })->with([
        'package' => [Profile::Package, true],
        'not loaded' => [Profile::App, false],
    ]);
});

describe('the skeleton config ignore', function (): void {
    it('ignores arrayFilter.strict on the skeleton config files that exist', function (): void {
        PresetHarness::touch($this->root, 'config/app.php');

        expect(PresetHarness::ignores(presetWith(Profile::App, $this->root, installed: ['laravel/framework'])))
            ->toContain(['identifier' => 'arrayFilter.strict', 'paths' => [$this->root . '/config/app.php'], 'reportUnmatched' => false]);
    });

    it('adds nothing without the framework, the files, strict-rules or the app profile', function (Profile $profile, bool $files, bool $framework, bool $strict): void {
        if ($files) {
            PresetHarness::touch($this->root, 'config/app.php');
        }

        $loaded = $strict ? PresetHarness::REQUIRED_STACK : array_values(array_diff(PresetHarness::REQUIRED_STACK, ['phpstan/phpstan-strict-rules']));
        $config = PresetHarness::config($profile, $this->root, $loaded, $framework ? ['laravel/framework'] : []);

        expect(PresetHarness::ignoredIdentifiers($config))->not->toContain('arrayFilter.strict');
    })->with([
        'no framework' => [Profile::App, true, false, true],
        'no skeleton files' => [Profile::App, false, true, true],
        'no strict-rules' => [Profile::App, true, true, false],
        'package profile' => [Profile::Package, true, true, true],
    ]);
});

describe('the skeleton type ignores', function (): void {
    it('ignores the APP_URL and factory docblock errors on the files that exist', function (string $extension): void {
        PresetHarness::touch($this->root, 'config/filesystems.php', 'database/factories/UserFactory.php');

        expect(PresetHarness::ignores(presetWith(Profile::App, $this->root, [$extension])))->toContain(
            ['identifier' => 'argument.type', 'message' => Laravel::APP_URL_MESSAGE, 'paths' => [$this->root . '/config/filesystems.php'], 'reportUnmatched' => false],
            ['identifier' => 'method.childReturnType', 'message' => Laravel::FACTORY_DEFINITION_MESSAGE, 'paths' => [$this->root . '/database/factories'], 'reportUnmatched' => false],
        );
    })->with(['larastan/larastan', 'calebdw/phpstan-laravel']);

    it('adds nothing without the files, a Laravel extension or the app profile', function (Profile $profile, bool $files, bool $larastan): void {
        if ($files) {
            PresetHarness::touch($this->root, 'config/filesystems.php', 'database/factories/UserFactory.php');
        }

        expect(PresetHarness::ignoredIdentifiers(presetWith($profile, $this->root, $larastan ? ['larastan/larastan'] : [])))
            ->not->toContain('argument.type')
            ->not->toContain('method.childReturnType');
    })->with([
        'no files' => [Profile::App, false, true],
        'no Laravel extension' => [Profile::App, true, false],
        'package profile' => [Profile::Package, true, true],
    ]);

    it('keeps other errors on the same files', function (string $pattern, string $message): void {
        expect(preg_match($pattern, $message))->toBe(0);
    })->with([
        'another function' => [Laravel::APP_URL_MESSAGE, 'Parameter #1 $string of function trim expects string, bool|string given.'],
        'null given' => [Laravel::APP_URL_MESSAGE, 'Parameter #1 $string of function rtrim expects string, bool|string|null given.'],
        'another return type' => [Laravel::FACTORY_DEFINITION_MESSAGE, 'Return type (array<int, mixed>) of method UserFactory::definition() should be compatible with return type (array<model property of User, mixed>) of method Illuminate\\Database\\Eloquent\\Factories\\Factory<User>::definition()'],
    ]);
});

describe('hihaho/phpstan-rules', function (): void {
    beforeEach(function (): void {
        $this->hihaho = $this->root . '/vendor/hihaho/phpstan-rules';
    });

    it('includes the facade-spy and carbon presets when Mockery and Carbon are installed', function (Profile $profile): void {
        PresetHarness::touch($this->root, 'vendor/hihaho/phpstan-rules/presets/facade-spy.neon', 'vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon');

        expect(PresetHarness::includes(presetWith($profile, $this->root, ['hihaho/phpstan-rules'], ['mockery/mockery', 'nesbot/carbon'])))
            ->toContain($this->hihaho . '/presets/facade-spy.neon', $this->hihaho . '/presets/carbon-strict-mode.neon');
    })->with([Profile::App, Profile::Package]);

    it('leaves each preset out when its package is not installed', function (): void {
        PresetHarness::touch($this->root, 'vendor/hihaho/phpstan-rules/presets/facade-spy.neon', 'vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon');

        expect(implode("\n", PresetHarness::includes(presetWith(Profile::App, $this->root, ['hihaho/phpstan-rules']))))->not->toContain('hihaho');
    });

    it('includes nothing from a version without the preset files (v4.1.1 shape)', function (): void {
        PresetHarness::touch($this->root, 'vendor/hihaho/phpstan-rules/extension.neon', 'vendor/hihaho/phpstan-rules/named-argument-manifest.neon');
        $includes = PresetHarness::includes(presetWith(Profile::App, $this->root, ['hihaho/phpstan-rules'], ['mockery/mockery', 'nesbot/carbon', 'hihaho/rector-rules']));

        expect($includes)->toContain($this->hihaho . '/named-argument-manifest.neon')
            ->and(implode("\n", $includes))->not->toContain('/presets/');
    });

    it('leaves the manifest out of a version that dropped it (5.0.0 draft shape)', function (): void {
        PresetHarness::touch($this->root, 'vendor/hihaho/phpstan-rules/presets/facade-spy.neon', 'vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon');
        $config = presetWith(Profile::App, $this->root, ['hihaho/phpstan-rules'], ['mockery/mockery', 'nesbot/carbon', 'hihaho/rector-rules']);

        expect(PresetHarness::includes($config))->not->toContain($this->hihaho . '/named-argument-manifest.neon')
            ->and(PresetHarness::parameters($config))->not->toHaveKey('namedArgumentManifest');
    });

    it('includes the named-argument manifest for an app with hihaho/rector-rules', function (): void {
        PresetHarness::touch($this->root, 'vendor/hihaho/phpstan-rules/named-argument-manifest.neon');
        $config = presetWith(Profile::App, $this->root, ['hihaho/phpstan-rules'], ['hihaho/rector-rules']);

        expect(PresetHarness::includes($config))->toContain($this->hihaho . '/named-argument-manifest.neon')
            ->and(PresetHarness::parameters($config)['namedArgumentManifest'])->toBe(['outputPath' => $this->root . '/.config/named-arguments-manifest.json']);
    });

    it('leaves the manifest out of a package and of an app without hihaho/rector-rules', function (Profile $profile, bool $rectorRules): void {
        PresetHarness::touch($this->root, 'vendor/hihaho/phpstan-rules/named-argument-manifest.neon');
        $config = presetWith($profile, $this->root, ['hihaho/phpstan-rules'], $rectorRules ? ['hihaho/rector-rules'] : []);

        expect(PresetHarness::includes($config))->not->toContain($this->hihaho . '/named-argument-manifest.neon');
    })->with([
        'package' => [Profile::Package, true],
        'app without rector-rules' => [Profile::App, false],
    ]);

    it('derives the route files, subfolders included, without console and channels', function (): void {
        PresetHarness::touch($this->root, 'routes/web.php', 'routes/api/v1.php', 'routes/console.php', 'routes/channels.php', 'routes/README.md');

        expect(PresetHarness::parameters(presetWith(Profile::App, $this->root, ['hihaho/phpstan-rules']))['routeFiles'])
            ->toBe([$this->root . '/routes/api/v1.php', $this->root . '/routes/web.php']);
    });

    it('lists every provider as a route binding provider', function (): void {
        PresetHarness::touch($this->root, 'app/Providers/RouteServiceProvider.php', 'app/Providers/BillingServiceProvider.php');

        expect(PresetHarness::parameters(presetWith(Profile::App, $this->root, ['hihaho/phpstan-rules']))['routeBindingProviders'])
            ->toBe(['App\Providers\BillingServiceProvider', 'App\Providers\RouteServiceProvider']);
    });

    it('derives no route parameters for a package or without routes and providers', function (Profile $profile, bool $files): void {
        if ($files) {
            PresetHarness::touch($this->root, 'routes/web.php', 'app/Providers/AppServiceProvider.php');
        }

        $parameters = PresetHarness::parameters(presetWith($profile, $this->root, ['hihaho/phpstan-rules']));

        expect($parameters)->not->toHaveKey('routeFiles')->not->toHaveKey('routeBindingProviders');
    })->with([
        'package' => [Profile::Package, true],
        'app without them' => [Profile::App, false],
    ]);

    it('points the namespace rules at App, and the Livewire rule only with Livewire', function (): void {
        file_put_contents($this->root . '/composer.json', '{"autoload": {"psr-4": {"App\\\\": "app/"}}}');
        $app = ['namespaces' => ['App']];

        expect(PresetHarness::parameters(presetWith(Profile::App, $this->root, ['hihaho/phpstan-rules'], ['livewire/livewire'])))
            ->toMatchArray(['swallowedException' => $app, 'unescapedHtml' => $app, 'unlockedLivewireIdProperty' => $app])
            ->and(PresetHarness::parameters(presetWith(Profile::App, $this->root, ['hihaho/phpstan-rules'])))
            ->toHaveKey('swallowedException')->not->toHaveKey('unlockedLivewireIdProperty');
    });

    it('leaves the namespace rules inert for a package and for an app without the App namespace', function (Profile $profile, string $namespace): void {
        file_put_contents($this->root . '/composer.json', json_encode(['autoload' => ['psr-4' => [$namespace => 'app/']]]));

        expect(PresetHarness::parameters(presetWith($profile, $this->root, ['hihaho/phpstan-rules'], ['livewire/livewire'])))
            ->not->toHaveKey('swallowedException')->not->toHaveKey('unescapedHtml')->not->toHaveKey('unlockedLivewireIdProperty');
    })->with([
        'package' => [Profile::Package, 'App\\'],
        'app with another namespace' => [Profile::App, 'Acme\\'],
    ]);

    it('lets a repo remove a default preset by its vendor path', function (): void {
        PresetHarness::touch($this->root, 'vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon');
        $loaded = [...PresetHarness::REQUIRED_STACK, 'hihaho/phpstan-rules'];
        $project = PresetHarness::project($this->root, [...$loaded, 'nesbot/carbon']);
        $config = PresetFactory::build(Profile::App, $project, LoadedExtensions::from($loaded, $project))
            ->withoutIncludes(['vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon'])
            ->toArray();

        expect(PresetHarness::includes($config))->not->toContain($this->hihaho . '/presets/carbon-strict-mode.neon');
    });

    it('lets a repo replace the derived route files, given as absolute paths', function (): void {
        PresetHarness::touch($this->root, 'routes/web.php', 'routes/api.php');
        $loaded = [...PresetHarness::REQUIRED_STACK, 'hihaho/phpstan-rules'];
        $project = PresetHarness::project($this->root, $loaded);
        $config = PresetFactory::build(Profile::App, $project, LoadedExtensions::from($loaded, $project))
            ->withParameters(['routeFiles' => [$this->root . '/routes/web.php']], replace: true)
            ->toArray();

        expect(PresetHarness::parameters($config)['routeFiles'])->toBe([$this->root . '/routes/web.php']);
    });

    it('sets nothing when hihaho/phpstan-rules is not loaded', function (): void {
        PresetHarness::touch($this->root, 'routes/web.php', 'vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon');
        $config = presetWith(Profile::App, $this->root, installed: ['hihaho/phpstan-rules', 'nesbot/carbon']);

        expect(PresetHarness::parameters($config))->not->toHaveKey('routeFiles')
            ->and(implode("\n", PresetHarness::includes($config)))->not->toContain('hihaho');
    });
});
