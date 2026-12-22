<?php declare(strict_types=1);

namespace Vendor\Lib;

/**
 * Stands in for another package's internal class.
 *
 * @internal
 */
final class Thing
{
    public function name(): string
    {
        return 'thing';
    }
}
