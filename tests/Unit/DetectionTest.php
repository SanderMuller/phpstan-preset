<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Internal\ComposerProject;
use SanderMuller\PhpstanPreset\Internal\LoadedExtensions;
use SanderMuller\PhpstanPreset\Internal\Profile;
use SanderMuller\PhpstanPreset\Tests\Support\PresetHarness;

beforeEach(function (): void {
    $this->root = PresetHarness::temporaryRoot();
});

afterEach(function (): void {
    PresetHarness::remove($this->root);
});

it('finds the installation that contains the preset', function (): void {
    $project = ComposerProject::current();

    expect($project->rootName)->toBe(ComposerProject::PACKAGE_NAME)
        ->and($project->isInstalled('phpstan/phpstan'))->toBeTrue()
        ->and($project->installPath('phpstan/phpstan'))->toBe(realpath(dirname(__DIR__, 2) . '/vendor/phpstan/phpstan'));
});

it('never counts the root package as installed', function (): void {
    $project = new ComposerProject('acme/project', $this->root, ['acme/project' => ['version' => '1.0.0.0', 'install_path' => $this->root]]);

    expect($project->isInstalled('acme/project'))->toBeFalse()
        ->and($project->installPath('acme/project'))->toBeNull();
});

it('does not count a package that is only replaced or provided', function (): void {
    $project = new ComposerProject('acme/project', $this->root, ['psr/log-implementation' => ['provided' => ['1.0.0']]]);

    expect($project->isInstalled('psr/log-implementation'))->toBeFalse()
        ->and($project->isInstalled('absent/package'))->toBeFalse();
});

it('throws and names the setting when extension-installer loaded nothing', function (): void {
    LoadedExtensions::from([], PresetHarness::project($this->root, []));
})->throws(RuntimeException::class, 'config.allow-plugins.phpstan/extension-installer');

it('reads the extensions from the generated installer config', function (): void {
    $extensions = LoadedExtensions::current(ComposerProject::current());

    expect($extensions->has('phpstan/phpstan-strict-rules'))->toBeTrue()
        ->and($extensions->has('phpstan/phpstan'))->toBeFalse();
});

it('never counts the root package as a loaded extension', function (): void {
    PresetHarness::touch($this->root, 'routes/web.php', 'vendor/hihaho/phpstan-rules/presets/carbon-strict-mode.neon');
    $config = PresetHarness::config(
        Profile::App,
        $this->root,
        [...PresetHarness::REQUIRED_STACK, 'hihaho/phpstan-rules'],
        installed: ['nesbot/carbon'],
        name: 'hihaho/phpstan-rules',
    );

    expect(PresetHarness::parameters($config))->not->toHaveKey('routeFiles')
        ->and(implode("\n", PresetHarness::includes($config)))->not->toContain('hihaho');
});

it('sets no key of an extension that is installed but not loaded', function (): void {
    $loaded = array_values(array_diff(PresetHarness::REQUIRED_STACK, ['phpstan/phpstan-strict-rules']));
    $config = PresetHarness::config(Profile::App, $this->root, $loaded, installed: ['phpstan/phpstan-strict-rules', 'larastan/larastan']);

    expect(PresetHarness::parameters($config))->not->toHaveKey('strictRules')->not->toHaveKey('checkModelProperties');
});
