<?php declare(strict_types=1);

namespace Acme\Greeting\Tests;

use Acme\Greeting\Greeter;
use PHPUnit\Framework\TestCase;

final class GreeterTest extends TestCase
{
    public function testItGreets(): void
    {
        $this->assertSame('Hello, Ada', new Greeter()->greet('Ada'));
    }
}
