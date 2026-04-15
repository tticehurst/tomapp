<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use LdapRecord\Connection;
use LdapRecord\Container;
use LdapRecord\Laravel\Testing\DirectoryEmulator;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Cache::put('setup_complete', true);

        Container::addConnection(new Connection([
            'hosts' => ['127.0.0.1'],
        ]), 'default');

        Container::setDefaultConnection('default');

        DirectoryEmulator::setup('default');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}
