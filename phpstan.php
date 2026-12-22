<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

// This repo analyses itself with its own preset. phpstan.neon.dist loads this file.
return Preset::package()
    // Project trees that the boot tests run PHPStan on; not package code.
    ->withExcludePaths([
        'tests/Fixtures',
    ])
    ->build();
