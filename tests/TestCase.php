<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Application;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety net: tests must only ever run on the in-memory SQLite database from phpunit.xml.
     * A cached configuration (php artisan config:cache / optimize) makes Laravel ignore phpunit.xml
     * and the tests would then run on the real MySQL database.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        if ($app->configurationIsCached() || $app['config']->get('database.default') !== 'sqlite') {
            throw new \RuntimeException(
                'Tests refused: the configuration is cached or the database is not SQLite. '
                .'Run "php artisan config:clear" and retry (tests must never touch the real database).'
            );
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
