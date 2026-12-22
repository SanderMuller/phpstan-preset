<?php declare(strict_types=1);

use Acme\Greeting\Internal\Formatter;
use Vendor\Lib\Thing;

function usesInternalApi(): string
{
    return new Formatter()->format('Ada') . new Thing()->name();
}
