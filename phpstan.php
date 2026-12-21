<?php declare(strict_types=1);

use SanderMuller\PhpstanPreset\Preset;

// This repo analyses itself with its own preset. phpstan.neon.dist loads this file.
return Preset::package()
    // Project trees that the boot tests run PHPStan on; not package code.
    ->withExcludePaths(['tests/Fixtures'])
    // The tests exercise the package's own @internal classes, and Pest test files have no namespace.
    ->withIgnoredError(identifier: 'classConstant.internalClass', paths: ['tests/*'])
    ->withIgnoredError(identifier: 'classConstant.internalEnum', paths: ['tests/*'])
    ->withIgnoredError(identifier: 'new.internalClass', paths: ['tests/*'])
    ->withIgnoredError(identifier: 'parameter.internalEnum', paths: ['tests/*'])
    ->withIgnoredError(identifier: 'property.internalClass', paths: ['tests/*'])
    ->withIgnoredError(identifier: 'staticMethod.internalClass', paths: ['tests/*'])
    ->build();
