<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Runs before RefreshDatabase resets the database: never touch the real MySQL data
    protected function setUpTraits()
    {
        if (config('database.default') !== 'sqlite') {
            throw new \RuntimeException(
                'Tests must run on SQLite. Run "php artisan config:clear" and check phpunit.xml.'
            );
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}