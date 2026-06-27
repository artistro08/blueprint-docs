<?php

namespace Artistro08\BlueprintDocs\Tests\Feature;

use Artistro08\BlueprintDocs\Generation\BlueprintDocGenerator;
use Artistro08\BlueprintDocs\Generation\DriftReporter;
use Artistro08\BlueprintDocs\Generation\FieldDocRenderer;
use Artistro08\BlueprintDocs\Generation\SourceDiscovery;
use Artistro08\BlueprintDocs\Generation\StubResolver;
use Artistro08\BlueprintDocs\Tests\TestCase;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

class DriftReporterTest extends TestCase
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

    private function renderer(): FieldDocRenderer
    {
        return new FieldDocRenderer(new StubResolver);
    }

    private function makePages(array $fields): void
    {
        Collection::make('pages')->title('Pages')->save();
        Blueprint::make('page')->setNamespace('collections.pages')->setContents([
            'title' => 'Page',
            'tabs' => ['main' => ['fields' => $fields]],
        ])->save();
    }

    public function test_flags_undocumented_blueprint(): void
    {
        $this->makePages([['handle' => 'title', 'field' => ['type' => 'text']]]);

        $report = (new DriftReporter($this->renderer()))->report();

        $this->assertContains('collection-pages-page', $report['undocumented']);
    }

    public function test_flags_orphaned_entry(): void
    {
        Collection::make('documentation')->title('Documentation')->save();
        Entry::make()->collection('documentation')->slug('collection-ghost-ghost')->data([
            'source_type' => 'collection', 'source_handle' => 'ghost',
            'blueprint_handle' => 'ghost', 'documented_handles' => [],
        ])->save();

        $report = (new DriftReporter($this->renderer()))->report();

        $this->assertContains('collection-ghost-ghost', $report['orphaned']);
    }

    public function test_user_blueprint_refetch_key_derivation(): void
    {
        // Preconditions: user source must be discovered and have no namespace.
        $userSource = collect(SourceDiscovery::all())->firstWhere('type', 'user');
        $this->assertNotNull($userSource, 'User source must be discovered');
        $this->assertNull($userSource->blueprint->namespace(), 'User blueprint namespace must be null');

        // Generate docs for the user source so a documentation entry exists.
        (new BlueprintDocGenerator($this->renderer()))->generate(false, 'user:user');

        // On an unchanged user blueprint, report() must NOT flag the user slug as changed.
        // This exercises the real refetch path: find('user') ?? $source->blueprint.
        // A key-derivation regression producing '.user' would break refetch; this catches it.
        $report = (new DriftReporter($this->renderer()))->report();
        $this->assertNotContains(
            $userSource->slug(),
            $report['changed'],
            "Unchanged user blueprint must not appear in changed (key-derivation regression would produce '.user')"
        );
    }

    public function test_flags_changed_handles(): void
    {
        $this->makePages([['handle' => 'title', 'field' => ['type' => 'text']]]);
        (new BlueprintDocGenerator($this->renderer()))->generate();

        Blueprint::make('page')->setNamespace('collections.pages')->setContents([
            'title' => 'Page',
            'tabs' => ['main' => ['fields' => [
                ['handle' => 'title', 'field' => ['type' => 'text']],
                ['handle' => 'subtitle', 'field' => ['type' => 'text']],
            ]]],
        ])->save();

        $report = (new DriftReporter($this->renderer()))->report();

        $this->assertContains('collection-pages-page', $report['changed']);
    }
}
