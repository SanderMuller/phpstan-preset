<?php declare(strict_types=1);

use Illuminate\Foundation\Application;

/*
 * Larastan's LarastanStubFilesExtension reads LARAVEL_VERSION. Larastan defines it only when it
 * boots an application, and can leave it undefined otherwise (larastan#2480). sandermuller/phpstan-preset
 * loads this file as a PHPStan bootstrap file when Larastan is loaded.
 */
if (! defined('LARAVEL_VERSION') && class_exists(Application::class)) {
    define('LARAVEL_VERSION', Application::VERSION);
}
