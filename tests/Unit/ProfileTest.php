<?php declare(strict_types=1);

use SanderMuller\PhpstanPhpConfig\PHPStanConfig;
use SanderMuller\PhpstanPreset\Internal\LoadedExtensions;
use SanderMuller\PhpstanPreset\Internal\PresetFactory;
use SanderMuller\PhpstanPreset\Internal\Profile;
use SanderMuller\PhpstanPreset\Tests\Support\PresetHarness;

beforeEach(function (): void {
    $this->root = PresetHarness::temporaryRoot();
});

afterEach(function (): void {
    PresetHarness::remove($this->root);
});

describe('base settings', function (): void {
    it('sets the shared parameters for both profiles', function (Profile $profile): void {
        $parameters = PresetHarness::parameters(PresetHarness::config($profile, $this->root));

        expect($parameters)->toMatchArray([
            'tmpDir' => $this->root . '/.cache/phpstan',
            'level' => 'max',
            'editorUrl' => 'phpstorm://open?file=%%file%%&line=%%line%%',
            'treatPhpDocTypesAsCertain' => false,
            'checkTooWideReturnTypesInProtectedAndPublicMethods' => true,
            'checkTooWideParameterOutInProtectedAndPublicMethods' => true,
            'checkTooWideThrowTypesInProtectedAndPublicMethods' => true,
            'reportAlwaysTrueInLastCondition' => true,
            'reportAnyTypeWideningInVarTag' => true,
        ])->not->toHaveKey('phpVersion');
    })->with([Profile::App, Profile::Package]);

    it('includes bleeding edge, and the baseline only when it exists', function (): void {
        expect(PresetHarness::includes(PresetHarness::config(Profile::Package, $this->root)))->toContain(PHPStanConfig::BLEEDING_EDGE)
            ->not->toContain($this->root . '/phpstan-baseline.neon');

        PresetHarness::touch($this->root, 'phpstan-baseline.neon');

        expect(PresetHarness::includes(PresetHarness::config(Profile::Package, $this->root)))->toContain($this->root . '/phpstan-baseline.neon');
    });

    it('ignores unused traits everywhere and Pest internals in tests', function (Profile $profile): void {
        expect(PresetHarness::ignores(PresetHarness::config($profile, $this->root)))->toContain(
            ['identifier' => 'trait.unused', 'reportUnmatched' => false],
            ['identifier' => 'method.internalClass', 'paths' => [$this->root . '/tests/*'], 'reportUnmatched' => false],
        );
    })->with([Profile::App, Profile::Package]);

    it('analyses the app paths that exist', function (): void {
        PresetHarness::touch($this->root, '.config/boost.php', 'app/A.php', 'bootstrap/app.php', 'routes/web.php', 'tests/ATest.php', 'src/Ignored.php');

        expect(PresetHarness::parameters(PresetHarness::config(Profile::App, $this->root))['paths'])
            ->toBe([$this->root . '/.config', $this->root . '/app', $this->root . '/bootstrap', $this->root . '/routes', $this->root . '/tests']);
    });

    it('analyses the package paths that exist', function (): void {
        PresetHarness::touch($this->root, 'src/A.php', 'workbench/app/B.php', 'app/Ignored.php');

        expect(PresetHarness::parameters(PresetHarness::config(Profile::Package, $this->root))['paths'])
            ->toBe([$this->root . '/src', $this->root . '/workbench']);
    });

    it('sets no paths when none exists', function (): void {
        expect(PresetHarness::parameters(PresetHarness::config(Profile::Package, $this->root)))->not->toHaveKey('paths');
    });

    it('lets withPaths() replace the detected paths', function (): void {
        PresetHarness::touch($this->root, 'src/A.php', 'tests/ATest.php', 'lib/B.php');
        $project = PresetHarness::project($this->root, PresetHarness::REQUIRED_STACK);
        $config = PresetFactory::build(
            Profile::Package,
            $project,
            LoadedExtensions::from(PresetHarness::REQUIRED_STACK, $project),
        )->withPaths(['lib']);

        expect(PresetHarness::parameters($config->toArray())['paths'])->toBe([$this->root . '/lib']);
    });

    it('excludes the app caches that exist', function (): void {
        PresetHarness::touch($this->root, 'bootstrap/cache/packages.php');

        expect(PresetHarness::parameters(PresetHarness::config(Profile::App, $this->root))['excludePaths'])->toBe(['analyseAndScan' => [$this->root . '/bootstrap/cache']]);

        PresetHarness::touch($this->root, '.cache/x');

        expect(PresetHarness::parameters(PresetHarness::config(Profile::App, $this->root))['excludePaths'])
            ->toBe(['analyseAndScan' => [$this->root . '/bootstrap/cache', $this->root . '/.cache']]);
    });

    it('excludes nothing for a package', function (): void {
        PresetHarness::touch($this->root, 'bootstrap/cache/packages.php', '.cache/x');

        expect(PresetHarness::parameters(PresetHarness::config(Profile::Package, $this->root)))->not->toHaveKey('excludePaths');
    });

    it('ignores already-narrowed assertions in app tests only', function (): void {
        $narrowed = ['staticMethod.alreadyNarrowedType', 'method.alreadyNarrowedType'];

        expect(PresetHarness::ignoredIdentifiers(PresetHarness::config(Profile::App, $this->root)))->toContain(...$narrowed)
            ->and(PresetHarness::ignoredIdentifiers(PresetHarness::config(Profile::Package, $this->root)))->not->toContain(...$narrowed);
    });
});

describe('required stack', function (): void {
    it('configures each extension of the stack', function (): void {
        $config = PresetHarness::config(Profile::Package, $this->root);
        $spaze = $this->root . '/vendor/spaze/phpstan-disallowed-calls';

        expect(PresetHarness::parameters($config))->toMatchArray([
            'strictRules' => ['allRules' => true],
            'type_coverage' => ['return' => 100, 'param' => 100, 'property' => 100, 'constant' => 100],
            'type_perfect' => [
                'null_over_false' => true,
                'narrow_return' => true,
                'narrow_param' => true,
                'no_param_type_removal' => true,
                'no_isset_on_object' => true,
                'no_empty_on_object' => true,
            ],
            'cognitive_complexity' => ['class' => 80, 'function' => 20],
        ])->and(PresetHarness::includes($config))->toContain(
            $spaze . '/disallowed-dangerous-calls.neon',
            $spaze . '/disallowed-execution-calls.neon',
            $spaze . '/disallowed-insecure-calls.neon',
        );
    });

    it('sets no key for an extension of the stack that is not loaded', function (string $extension, string $key): void {
        $loaded = array_values(array_diff(PresetHarness::REQUIRED_STACK, [$extension]));
        $config = PresetHarness::config(Profile::Package, $this->root, $loaded, installed: [$extension]);

        expect(array_key_exists($key, PresetHarness::parameters($config)) || str_contains(implode("\n", PresetHarness::includes($config)), $key))->toBeFalse();
    })->with([
        ['phpstan/phpstan-strict-rules', 'strictRules'],
        ['tomasvotruba/type-coverage', 'type_coverage'],
        ['tomasvotruba/type-coverage', 'type_perfect'],
        ['tomasvotruba/cognitive-complexity', 'cognitive_complexity'],
        ['spaze/phpstan-disallowed-calls', 'disallowed-'],
    ]);
});

it('closes the project type for an app and leaves it alone for a package', function (): void {
    $root = PresetHarness::temporaryRoot();

    try {
        expect(PresetHarness::parameters(PresetHarness::config(Profile::App, $root))['projectType'])->toBe('closed')
            ->and(PresetHarness::parameters(PresetHarness::config(Profile::Package, $root)))->not->toHaveKey('projectType');
    } finally {
        PresetHarness::remove($root);
    }
});
