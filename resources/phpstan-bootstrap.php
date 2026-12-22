<?php declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Foundation\Application;

/*
 * Larastan's LarastanStubFilesExtension reads LARAVEL_VERSION. Larastan defines it only when it
 * boots an application, and can leave it undefined otherwise (larastan#2480). sandermuller/phpstan-preset
 * loads this file as a PHPStan bootstrap file when Larastan is loaded.
 *
 * Application::VERSION is the value Larastan would use. When the class does not autoload yet, the
 * installed laravel/framework version is the fallback, without its "v" prefix: Larastan compares
 * the value with version_compare().
 */
if (! defined('LARAVEL_VERSION')) {
    $laravelVersion = null;

    if (class_exists(Application::class)) {
        $laravelVersion = Application::VERSION;
    } elseif (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('laravel/framework')) {
        $laravelVersion = ltrim((string) InstalledVersions::getPrettyVersion('laravel/framework'), 'v');
    }

    if ($laravelVersion !== null && $laravelVersion !== '') {
        define('LARAVEL_VERSION', $laravelVersion);
    }

    unset($laravelVersion);
}
