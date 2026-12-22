<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Internal\ComposerProject;
use SanderMuller\PhpstanPreset\Internal\Hihaho;
use SanderMuller\PhpstanPreset\Internal\LoadedExtensions;
use SanderMuller\PhpstanPreset\Internal\PresetFactory;
use SanderMuller\PhpstanPreset\Internal\Profile;
use SanderMuller\PhpstanPreset\Tests\Support\FixtureProject;
use SanderMuller\PhpstanPreset\Tests\Support\PresetHarness;

/*
 * Runs the real PHPStan on a copy of each fixture. CI runs these tests in two legs: with every
 * optional extension and Larastan installed, and with none of them, each also at the lowest
 * allowed versions. A key that a loaded extension does not know, or an include that
 * extension-installer already loads, fails the run in every leg.
 */

function loaded(string $package): bool
{
    return LoadedExtensions::current(ComposerProject::current())->has($package);
}

/**
 * Writes phpstan.php into a copy of the fixture and analyses it.
 *
 * @return array{exit: int, errors: list<string>, messages: list<string>, output: string}
 */
function analyseFixture(string $fixture, string $config): array
{
    $project = FixtureProject::create($fixture, vendor: str_starts_with($fixture, 'package-'));

    try {
        $project->writeConfig($config);

        return $project->analyse();
    } finally {
        $project->remove();
    }
}

it('analyses each fixture without a config error', function (string $fixture, string $preset): void {
    $result = analyseFixture($fixture, sprintf('return %s->build();', $preset));

    expect($result['output'])->toContain('"totals"')
        ->and($result['errors'])
        ->toBeEmpty();

    // Without Larastan, PHPStan cannot see the model's columns; the clean result needs the full leg.
    if (loaded('larastan/larastan') || $fixture === 'package-project') {
        expect($result['messages'])
            ->toBeEmpty()
            ->and($result['exit'])->toBe(0);
    }
})->with([
    'app' => ['laravel-app', "Preset::app(__DIR__)->withBootstrapFiles(['autoload.php'])"],
    'package' => ['package-project', 'Preset::package(__DIR__)'],
]);

it('matches every Laravel ignore of the preset', function (): void {
    $result = analyseFixture('laravel-app', <<<'PHP'
        $config = Preset::app(__DIR__)->withBootstrapFiles(['autoload.php'])->toArray();

        // The preset sets reportUnmatched: false; a wrong pattern would then fail silently.
        foreach ($config['parameters']['ignoreErrors'] as $index => $entry) {
            if (in_array($entry['identifier'] ?? null, ['staticMethod.dynamicCall', 'arrayFilter.strict', 'argument.type', 'method.childReturnType'], true)) {
                $config['parameters']['ignoreErrors'][$index]['reportUnmatched'] = true;
            }
        }

        return $config;
        PHP);

    expect($result['errors'])
        ->toBeEmpty()
        ->and($result['messages'])
        ->toBeEmpty()
        ->and($result['output'])->toContain('"totals"');
})->skip(! loaded('larastan/larastan'), 'Needs the leg with Larastan.');

it('names hihaho preset files that the installed version ships', function (): void {
    $project = ComposerProject::current();
    $loaded = LoadedExtensions::current($project);
    $hihaho = (string) $project->installPath(Hihaho::PACKAGE);
    $root = __DIR__ . '/../Fixtures/laravel-app';
    $includes = PresetHarness::includes(PresetFactory::build(Profile::App, $project, $loaded, $root)->toArray());

    expect(array_values(array_filter($includes, static fn (string $include): bool => str_starts_with($include, $hihaho . '/'))))->toBe([
        $hihaho . '/presets/facade-spy.neon',
        $hihaho . '/presets/carbon-strict-mode.neon',
        $hihaho . '/named-argument-manifest.neon',
    ]);

    foreach (['artisan-pending-command', 'final-class-mocks', 'disallowed-str-limit', 'disallowed-file-responses'] as $optIn) {
        expect($hihaho . '/presets/' . $optIn . '.neon')->toBeFile();
    }
})->skip(! loaded(Hihaho::PACKAGE), 'Needs the leg with hihaho/phpstan-rules.');

/**
 * The PHP examples of the README, with Preset::app() and Preset::package() pointed at the
 * fixture copy instead of the Composer project root.
 *
 * @return array<string, array{string}>
 */
function readmeExamples(): array
{
    preg_match_all('/```php\n(.*?)```/s', (string) file_get_contents(dirname(__DIR__, 2) . '/README.md'), $blocks);
    $examples = [];

    foreach ($blocks[1] as $index => $block) {
        $code = str_starts_with($block, '<?php') ? $block : "<?php declare(strict_types=1);\n\nuse SanderMuller\\PhpstanPreset\\Preset;\n\n" . $block;
        $examples['example ' . ($index + 1)] = [str_replace(['Preset::app()', 'Preset::package()'], ['Preset::app(__DIR__)', 'Preset::package(__DIR__)'], $code)];
    }

    return $examples;
}

it('loads each README example', function (string $example): void {
    // A vendor link, so the examples' vendor/hihaho/... paths resolve as in a real project.
    $project = FixtureProject::create('laravel-app', vendor: true);

    try {
        file_put_contents($project->root . '/phpstan.php', $example);
        $process = $project->run(['dump-parameters', '-c', 'phpstan.php', '--json']);
    } finally {
        $project->remove();
    }

    expect($process->getExitCode())->toBe(0, $process->getOutput() . $process->getErrorOutput())
        ->and(json_decode($process->getOutput(), associative: true))->toBeArray();
})->with(readmeExamples())->skip(! loaded('symplify/phpstan-rules') || ! loaded(Hihaho::PACKAGE), 'Needs the leg with symplify and hihaho.');

it("ignores a package test that uses its own internal API, and still reports another package's", function (): void {
    $result = analyseFixture('package-internal', 'return Preset::package(__DIR__)->build();');

    expect($result['errors'])->toBeEmpty()
        ->and($result['messages'])->toBe(['tests/InternalTest.php: Instantiation of internal class Vendor\\Lib\\Thing. [new.internalClass]']);
})->skip(! ComposerProject::current()->isInstalled('orchestra/testbench'), "The fixture's Testbench test needs orchestra/testbench.");
