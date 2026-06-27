<?php

namespace Artistro08\BlueprintDocs\Tests\Unit;

use Artistro08\BlueprintDocs\ServiceProvider;
use Artistro08\BlueprintDocs\Tests\TestCase;

class BootTest extends TestCase
{
    public function test_addon_service_provider_is_registered(): void
    {
        $this->assertNotNull($this->app->getProvider(ServiceProvider::class));
    }
}
