<?php

namespace Artistro08\BlueprintDocs\Tests\Feature;

use Artistro08\BlueprintDocs\Tests\TestCase;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

class GenerateDocsCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Statamic writes entries to the real fixture dir; clean before each test.
        $docsEntriesDir = __DIR__.'/../__fixtures__/content/collections/documentation/';
        if (is_dir($docsEntriesDir)) {
            foreach (glob($docsEntriesDir.'*.md') ?: [] as $file) {
                unlink($file);
            }
        }
    }

    private function makePages(): void
    {
        Collection::make('pages')->title('Pages')->save();
        Blueprint::make('page')->setNamespace('collections.pages')->setContents([
            'title' => 'Page',
            'tabs' => ['main' => ['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text', 'display' => 'Title']],
            ]]],
        ])->save();
    }

    public function test_command_generates_entries(): void
    {
        $this->makePages();

        $this->artisan('blueprint-docs:generate')
            ->assertExitCode(0);

        $this->assertNotNull(Entry::query()->where('collection', 'documentation')
            ->where('slug', 'collection-pages-page')->first());
    }

    public function test_force_overwrites_with_no_interaction(): void
    {
        $this->makePages();
        $this->artisan('blueprint-docs:generate')->run();

        $entry = Entry::query()->where('collection', 'documentation')
            ->where('slug', 'collection-pages-page')->first();
        $entry->set('body', 'hand edited')->save();

        $this->artisan('blueprint-docs:generate --force --no-interaction')->assertExitCode(0);

        $fresh = Entry::query()->where('collection', 'documentation')
            ->where('slug', 'collection-pages-page')->first();
        $this->assertStringContainsString('## Title', $fresh->get('body'));
    }
}
