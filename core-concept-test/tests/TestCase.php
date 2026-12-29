<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        // Inspect resolved settings before Laravel sets up RefreshDatabase.
        $connection = $app['config']->get('database.default');
        DatabaseIsolation::check(
            $app['config']->get('app.env'),
            $connection,
            $app['config']->get("database.connections.{$connection}", []),
        );

        return $app;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
