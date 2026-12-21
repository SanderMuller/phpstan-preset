<?php declare(strict_types=1);

// Stands in for Composer's autoloader in a real app: Larastan instantiates the models.
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = __DIR__ . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
});
