<?php

namespace Artistro08\BlueprintDocs\Generation;

use Statamic\Facades\Blueprint;
use Statamic\Facades\Entry;

class DriftReporter
{
    public function __construct(private FieldDocRenderer $renderer) {}

    /**
     * @return array{undocumented: string[], orphaned: string[], changed: string[]}
     */
    public function report(): array
    {
        $sources = collect(SourceDiscovery::all())->keyBy(fn (SourceBlueprint $s): string => $s->slug());

        $entries = Entry::query()->where('collection', 'documentation')->get()
            ->keyBy(fn ($entry): string => $entry->slug());

        $undocumented = $sources->keys()->diff($entries->keys())->values()->all();
        $orphaned = $entries->keys()->diff($sources->keys())->values()->all();

        $changed = [];
        foreach ($sources as $slug => $source) {
            if (! $entries->has($slug)) {
                continue;
            }
            // Refetch blueprint fresh from the Stache to avoid stale cached instances.
            // For user blueprints, namespace() is null, so the key is just the handle.
            $namespace = $source->blueprint->namespace();
            $bpHandle = $namespace ? $namespace.'.'.$source->blueprintHandle : $source->blueprintHandle;
            $freshBlueprint = Blueprint::find($bpHandle) ?? $source->blueprint;
            $current = $this->renderer->topLevelHandles($freshBlueprint->fields());
            $stored = $entries->get($slug)->get('documented_handles', []);
            if ($current !== $stored) {
                $changed[] = $slug;
            }
        }

        return ['undocumented' => $undocumented, 'orphaned' => $orphaned, 'changed' => $changed];
    }
}
