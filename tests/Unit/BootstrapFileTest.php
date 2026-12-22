<?php declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Foundation\Application;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Runs resources/phpstan-bootstrap.php in a PHP process with the given code before it, and
 * returns what the process prints.
 */
function runBootstrapFile(string $before): string
{
    $root = dirname(__DIR__, 2);
    $code = $before . ' require ' . var_export($root . '/resources/phpstan-bootstrap.php', true) . '; echo defined("LARAVEL_VERSION") ? LARAVEL_VERSION : "undefined";';
    $process = new Process([(string) new PhpExecutableFinder()->find(), '-r', $code], $root);
    $process->mustRun();

    return $process->getOutput();
}

it('defines LARAVEL_VERSION from the Application class when it autoloads', function (): void {
    $output = runBootstrapFile('require "vendor/autoload.php";');

    expect($output)->toBe(Application::VERSION);
});

it('falls back to the installed laravel/framework version when the Application class does not autoload', function (): void {
    $output = runBootstrapFile('require "vendor/composer/InstalledVersions.php"; ' . InstalledVersions::class . '::reload(require "vendor/composer/installed.php");');

    expect($output)->toBe(ltrim((string) InstalledVersions::getPrettyVersion('laravel/framework'), 'v'));
});

it('leaves LARAVEL_VERSION undefined when nothing tells the version', function (): void {
    expect(runBootstrapFile(''))->toBe('undefined');
});
