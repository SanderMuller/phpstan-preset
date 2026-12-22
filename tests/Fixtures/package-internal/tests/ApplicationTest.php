<?php declare(strict_types=1);

use Orchestra\Testbench\TestCase;

final class ApplicationTest extends TestCase
{
    public function testItResolvesTheConfig(): void
    {
        $this->assertNotNull($this->app->make('config'));
    }
}
