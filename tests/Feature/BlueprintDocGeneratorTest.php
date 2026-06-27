<?php

namespace Artistro08\BlueprintDocs\Tests\Feature;

use Artistro08\BlueprintDocs\Generation\BlueprintDocGenerator;
use Artistro08\BlueprintDocs\Generation\FieldDocRenderer;
use Artistro08\BlueprintDocs\Generation\StubResolver;
use Artistro08\BlueprintDocs\Tests\TestCase;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

class BlueprintDocGeneratorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Statamic writes entries to the real fixture dir; clean before each test.
        $docsEntriesDir = __DIR__.'/../__fixtures__/content/collections/documentation/';
        if (is_dir($docsEntriesDir)) {
            foreach (glob($docsEntriesDir.'*.md') as $file) {
                unlink($file);
            }
        }
    }

    private function makePagesCollection(): void
    {
        Collection::make('pages')->title('Pages')->save();
        Blueprint::make('page')->setNamespace('collections.pages')->setContents([
            'title' => 'Page',
            'tabs' => ['main' => ['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text', 'display' => 'Title']],
            ]]],
        ])->save();
    }

    private function generator(): BlueprintDocGenerator
    {
        return new BlueprintDocGenerator(new FieldDocRenderer(new StubResolver));
    }

    public function test_injects_description_under_overview(): void
    {
        $this->makePagesCollection();

        $generator = new BlueprintDocGenerator(
            new FieldDocRenderer(new StubResolver),
            ['collection-pages-page' => 'Pages are the standalone pages of the site.'],
        );
        $generator->generate();

        $body = Entry::query()->where('collection', 'documentation')
            ->where('slug', 'collection-pages-page')->first()->get('body');

        $this->assertStringContainsString('Pages are the standalone pages of the site.', $body);
        // The description sits between the Overview heading and the first tab.
        $this->assertTrue(
            strpos($body, 'Pages are the standalone pages of the site.') < strpos($body, '## Main')
        );
    }

    public function test_creates_one_entry_per_blueprint(): void
    {
        $this->makePagesCollection();

        $result = $this->generator()->generate();

        $entry = Entry::query()->where('collection', 'documentation')
            ->where('slug', 'collection-pages-page')->first();

        $this->assertNotNull($entry);
        $this->assertSame('collection', $entry->get('source_type'));
        $this->assertSame('pages', $entry->get('source_handle'));
        $this->assertStringContainsString('# Overview', $entry->get('body'));
        $this->assertStringContainsString('## Main', $entry->get('body'));
        $this->assertStringContainsString('### Title', $entry->get('body'));
        $this->assertStringNotContainsString('Pages — Page', $entry->get('body'));
        $this->assertContains('collection-pages-page', $result['created']);
    }

    public function test_rerun_skips_existing(): void
    {
        $this->makePagesCollection();
        $this->generator()->generate();

        $result = $this->generator()->generate();

        $this->assertContains('collection-pages-page', $result['skipped']);
        $this->assertEmpty($result['created']);
    }

    public function test_force_overwrites_body(): void
    {
        $this->makePagesCollection();
        $this->generator()->generate();

        $entry = Entry::query()->where('collection', 'documentation')
            ->where('slug', 'collection-pages-page')->first();
        $entry->set('body', 'hand edited')->save();

        $result = $this->generator()->generate(force: true);

        $fresh = Entry::query()->where('collection', 'documentation')
            ->where('slug', 'collection-pages-page')->first();
        $this->assertStringContainsString('### Title', $fresh->get('body'));
        $this->assertContains('collection-pages-page', $result['updated']);
    }

    public function test_source_filter_limits_generation(): void
    {
        $this->makePagesCollection();
        Collection::make('posts')->title('Posts')->save();

        $this->generator()->generate(sourceFilter: 'collection:posts');

        $this->assertNull(Entry::query()->where('collection', 'documentation')
            ->where('slug', 'collection-pages-page')->first());
        $this->assertNotNull(Entry::query()->where('collection', 'documentation')
            ->where('source_handle', 'posts')->first());
    }
}
