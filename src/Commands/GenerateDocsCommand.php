<?php

namespace Artistro08\BlueprintDocs\Commands;

use Artistro08\BlueprintDocs\Generation\BlueprintDocGenerator;
use Artistro08\BlueprintDocs\Generation\DriftReporter;
use Artistro08\BlueprintDocs\Generation\FieldDocRenderer;
use Artistro08\BlueprintDocs\Generation\StubResolver;
use Illuminate\Console\Command;
use Statamic\Facades\YAML;

class GenerateDocsCommand extends Command
{
    protected $signature = 'blueprint-docs:generate {--force : Overwrite all existing doc bodies} {--source= : Limit to one source, e.g. collection:pages}';

    protected $description = 'Generate client documentation from blueprints.';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        if ($force && $this->input->isInteractive() && ! $this->confirm('Overwrite ALL documentation bodies? Admin edits will be lost.', false)) {
            $this->warn('Aborted.');

            return self::SUCCESS;
        }

        $override = base_path('resources/blueprint-docs/stubs');
        $stubs = new StubResolver(is_dir($override) ? $override : null);
        $renderer = new FieldDocRenderer($stubs);
        $result = (new BlueprintDocGenerator($renderer, $this->descriptions()))->generate($force, $this->option('source'));

        $this->info(sprintf('Created %d, updated %d, skipped %d.', count($result['created']), count($result['updated']), count($result['skipped'])));

        $this->printDrift((new DriftReporter($renderer))->report());

        return self::SUCCESS;
    }

    /**
     * Per-entry overview descriptions, keyed by slug, from the project's
     * resources/blueprint-docs/descriptions.yaml (if present).
     *
     * @return array<string, string>
     */
    private function descriptions(): array
    {
        $path = base_path('resources/blueprint-docs/descriptions.yaml');

        if (! is_file($path)) {
            return [];
        }

        return array_filter(YAML::parse(file_get_contents($path)) ?? [], 'is_string');
    }

    /**
     * @param  array{undocumented: string[], orphaned: string[], changed: string[]}  $drift
     */
    private function printDrift(array $drift): void
    {
        if (! $drift['undocumented'] && ! $drift['orphaned'] && ! $drift['changed']) {
            $this->info('No drift detected.');

            return;
        }

        $this->newLine();
        $this->line('<comment>Drift report:</comment>');

        foreach (['undocumented' => 'Undocumented blueprints', 'orphaned' => 'Orphaned doc entries', 'changed' => 'Blueprints with changed fields'] as $key => $label) {
            if ($drift[$key]) {
                $this->line("  {$label}:");
                foreach ($drift[$key] as $slug) {
                    $this->line("    - {$slug}");
                }
            }
        }
    }
}
