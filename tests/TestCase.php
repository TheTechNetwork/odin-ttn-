<?php

namespace Tests;

use App\User;
use App\Website;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use ReflectionProperty;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function website(array $attributes = [], ?User $user = null): Website
    {
        return Website::create([
            'url' => 'https://example.com',
            'user_id' => ($user ?? User::factory()->create())->id,
            ...$attributes,
        ]);
    }

    /**
     * Websites are only limited to their owner outside the console, where tests normally run.
     */
    protected function actLikeAWebServer(): void
    {
        (new ReflectionProperty($this->app, 'isRunningInConsole'))->setValue($this->app, false);

        // The form tokens are only skipped by themselves in the console.
        $this->withoutMiddleware(PreventRequestForgery::class);
    }
}
