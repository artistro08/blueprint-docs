<?php

namespace Artistro08\BlueprintDocs;

use Artistro08\BlueprintDocs\Commands\GenerateDocsCommand;
use Statamic\Facades\CP\Nav;
use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{
    protected $vite = ['input' => ['resources/js/addon.js'], 'publicDirectory' => 'resources/dist'];

    protected $publishables = [
        __DIR__.'/../resources/stubs/fieldtypes' => 'resources/blueprint-docs/stubs',
    ];

    protected $commands = [
        GenerateDocsCommand::class,
    ];

    protected $routes = [
        'cp' => __DIR__.'/../routes/cp.php',
    ];

    public function bootAddon(): void
    {
        Nav::extend(function ($nav): void {
            $nav->create('Documentation')
                ->section('Tools')
                ->route('blueprint-docs.index')
                ->icon('docs');
        });
    }
}
