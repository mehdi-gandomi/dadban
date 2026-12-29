<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests simulate dadban running in Docker (the real setup, and
        // docker-compose.yml sets DADBAN_IN_DOCKER=1 there). CI is not in
        // Docker, so without this pin HostUrl::resolve() rewrites a saved
        // host.docker.internal provider/service address to localhost and
        // Http::fake() patterns for that host never match (ErrorLogTest,
        // OpenWebUiServiceTest, LlmAdminTest) — the request escapes to a
        // real localhost that does not exist in CI. Native-Windows mode
        // stays covered by the explicit HostUrl::resolve(..., false)
        // assertions. Re-pinned per test so an afterEach that unsets the
        // variable in one file cannot leak into the next file.
        putenv('DADBAN_IN_DOCKER=1');
        $_ENV['DADBAN_IN_DOCKER'] = '1';
        $_SERVER['DADBAN_IN_DOCKER'] = '1';
    }
}
