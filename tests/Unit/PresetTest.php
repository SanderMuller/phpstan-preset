<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;
use SanderMuller\PhpstanPreset\Tests\Support\PresetHarness;

it('builds both profiles for the Composer project that installed it', function (): void {
    $root = dirname(__DIR__, 2);

    foreach ([Preset::app(), Preset::package()] as $config) {
        expect(PresetHarness::parameters($config->toArray())['tmpDir'] ?? null)->toBe($root . '/.cache/phpstan');
    }
});

it('takes the project root as an argument', function (): void {
    $root = (string) realpath(__DIR__ . '/../Fixtures/package-project');

    expect(PresetHarness::parameters(Preset::package($root)->toArray())['paths'] ?? null)->toBe([$root . '/src', $root . '/tests']);
});

it('throws when the project root is not a directory', function (): void {
    Preset::app('/does/not/exist');
})->throws(RuntimeException::class, 'The project root "/does/not/exist" is not a directory.');
