<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests check the HTML and JSON, not the compiled CSS,
        // so they should not need "npm run dev" or "npm run build".
        $this->withoutVite();
    }
}
