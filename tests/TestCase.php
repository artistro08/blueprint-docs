<?php

namespace Artistro08\BlueprintDocs\Tests;

use Artistro08\BlueprintDocs\ServiceProvider;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk;

    protected string $addonServiceProvider = ServiceProvider::class;

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    }

    /**
     * Override the trait's teardown: its non-recursive mkdir() throws
     * "File exists" on Windows when deleteDirectory() leaves the directory
     * behind. Use idempotent filesystem helpers instead.
     */
    protected function deleteFakeStacheDirectory(): void
    {
        $files = app('files');

        $files->deleteDirectory($this->fakeStacheDirectory);
        $files->ensureDirectoryExists($this->fakeStacheDirectory);
        $files->put($this->fakeStacheDirectory.'/.gitkeep', '');
    }
}
