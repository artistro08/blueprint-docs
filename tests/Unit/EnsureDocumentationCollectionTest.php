<?php

namespace Artistro08\BlueprintDocs\Tests\Unit;

use Artistro08\BlueprintDocs\Generation\EnsureDocumentationCollection;
use Artistro08\BlueprintDocs\Tests\TestCase;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;

class EnsureDocumentationCollectionTest extends TestCase
{
    public function test_creates_collection_and_blueprint(): void
    {
        EnsureDocumentationCollection::handle();

        $this->assertNotNull(Collection::find('documentation'));

        $blueprint = Blueprint::find('collections.documentation.documentation');
        $this->assertNotNull($blueprint);
        $this->assertTrue($blueprint->hasField('body'));
        $this->assertTrue($blueprint->hasField('source_type'));

        $entryBlueprint = Collection::find('documentation')->entryBlueprint();
        $this->assertNotNull($entryBlueprint);
        $this->assertTrue($entryBlueprint->hasField('body'));
    }

    public function test_is_idempotent(): void
    {
        EnsureDocumentationCollection::handle();
        EnsureDocumentationCollection::handle();

        $this->assertNotNull(Collection::find('documentation'));
        $this->assertNotNull(Blueprint::find('collections.documentation.documentation'));
    }
}
