<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * Never let a test touch the real storage folders. Model hooks (for example removing a
     * listing's photo folder on force delete) would otherwise delete the developer's own files,
     * because test listings reuse ids such as 1. Tests that care call `Storage::fake()` again.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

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
