<?php

namespace AleefShop\PlatformCore\Tests;

use AleefShop\PlatformCore\PlatformCoreServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [PlatformCoreServiceProvider::class];
    }
}
