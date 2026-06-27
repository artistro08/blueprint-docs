<?php

namespace Artistro08\BlueprintDocs\Tests\Unit;

use Artistro08\BlueprintDocs\Generation\SourceDiscovery;
use Artistro08\BlueprintDocs\Tests\TestCase;
use Statamic\Facades\Collection;
use Statamic\Facades\Taxonomy;

class SourceDiscoveryTest extends TestCase
{
    public function test_discovers_collections_and_taxonomies(): void
    {
        Collection::make('pages')->title('Pages')->save();
        Taxonomy::make('topics')->title('Topics')->save();

        $sources = SourceDiscovery::all();

        $types = array_map(fn ($s) => $s->type, $sources);
        $this->assertContains('collection', $types);
        $this->assertContains('taxonomy', $types);
        $this->assertContains('user', $types);
    }

    public function test_excludes_documentation_collection(): void
    {
        Collection::make('documentation')->title('Documentation')->save();

        $handles = array_map(fn ($s) => $s->handle, SourceDiscovery::all());

        $this->assertNotContains('documentation', $handles);
    }

    public function test_slug_combines_type_handle_blueprint(): void
    {
        Collection::make('pages')->title('Pages')->save();

        $source = collect(SourceDiscovery::all())->firstWhere('handle', 'pages');

        $this->assertSame('collection-pages-page', $source->slug());
    }
}
