<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tests that switch the environment away from `testing` make the TrustHosts middleware call
     * `Request::setTrustedHosts()`, which is static and would otherwise leak into later tests.
     */
    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);

        parent::tearDown();
    }
}
