<?php

namespace Tests;

use App\Services\Ai\AiDriver;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\FixtureAiDriver;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(AiDriver::class, fn () => new FixtureAiDriver);
    }
}
