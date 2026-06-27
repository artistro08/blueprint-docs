<?php

namespace Artistro08\BlueprintDocs\Generation;

use Statamic\Facades\Entry;
use Statamic\Support\Str;

class BlueprintDocGenerator
{
    /**
     * @param  array<string, string>  $descriptions  Per-entry overview copy, keyed by slug.
     */
    public function __construct(private FieldDocRenderer $renderer, private array $descriptions = []) {}

    /**
     * @return array{created: string[], skipped: string[], updated: string[]}
     */
    public function generate(bool $force = false, ?string $sourceFilter = null): array
    {
        EnsureDocumentationCollection::handle();

        $result = ['created' => [], 'skipped' => [], 'updated' => []];

        foreach (SourceDiscovery::all() as $source) {
            if ($sourceFilter !== null && $sourceFilter !== "{$source->type}:{$source->handle}") {
                continue;
            }

            $slug = $source->slug();
            $existing = Entry::query()->where('collection', 'documentation')->where('slug', $slug)->first();

            if ($existing && ! $force) {
                $result['skipped'][] = $slug;

                continue;
            }

            $entry = $existing ?: Entry::make()->collection('documentation')->slug($slug);

            $entry->data(array_merge($entry->data()->all(), [
                'title' => "{$source->title} — {$source->blueprint->title()}",
                'source_type' => $source->type,
                'source_handle' => $source->handle,
                'blueprint_handle' => $source->blueprintHandle,
                'documented_handles' => $this->renderer->topLevelHandles($source->blueprint->fields()),
                'generated_at' => now()->format('Y-m-d H:i:s'),
                'body' => $this->bodyFor($source),
            ]))->save();

            $result[$existing ? 'updated' : 'created'][] = $slug;
        }

        return $result;
    }

    public function bodyFor(SourceBlueprint $source): string
    {
        $body = "# Overview\n\n";

        if ($description = trim((string) ($this->descriptions[$source->slug()] ?? ''))) {
            $body .= $description."\n\n";
        }

        foreach ($source->blueprint->tabs() as $tab) {
            $fields = $tab->fields();

            if ($fields->all()->isEmpty()) {
                continue;
            }

            $label = $tab->display() ?: Str::title($tab->handle() ?? 'Main');

            $body .= "## {$label}\n\n".$this->renderer->renderFields($fields, 3)."\n\n";
        }

        return rtrim($body);
    }
}
