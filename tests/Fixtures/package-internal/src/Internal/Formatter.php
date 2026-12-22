<?php declare(strict_types=1);

namespace Acme\Greeting\Internal;

/**
 * @internal
 */
final class Formatter
{
    public function format(string $name): string
    {
        return 'Hello, ' . $name;
    }
}
