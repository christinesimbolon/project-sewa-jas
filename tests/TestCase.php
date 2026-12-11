<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tes memakai admin buatan factory, jadi whitelist email produksi dimatikan.
        config(['sewajas.admin_email' => null]);
    }
}
