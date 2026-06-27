<?php

namespace Artistro08\BlueprintDocs\Generation;

use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;

class EnsureDocumentationCollection
{
    public static function handle(): void
    {
        if (! Collection::find('documentation')) {
            Collection::make('documentation')
                ->title('Documentation')
                ->save();
        }

        if (! Blueprint::find('collections.documentation.documentation')) {
            Blueprint::make('documentation')
                ->setNamespace('collections.documentation')
                ->setContents([
                    'title' => 'Documentation',
                    'tabs' => [
                        'main' => [
                            'display' => 'Documentation',
                            'sections' => [
                                [
                                    'fields' => [
                                        ['handle' => 'title', 'field' => ['type' => 'text', 'display' => 'Title']],
                                        ['handle' => 'body', 'field' => ['type' => 'markdown', 'display' => 'Body']],
                                    ],
                                ],
                            ],
                        ],
                        'details' => [
                            'display' => 'Details',
                            'sections' => [
                                [
                                    'fields' => [
                                        ['handle' => 'source_type', 'field' => ['type' => 'text', 'display' => 'Source Type', 'visibility' => 'read_only']],
                                        ['handle' => 'source_handle', 'field' => ['type' => 'text', 'display' => 'Source Handle', 'visibility' => 'read_only']],
                                        ['handle' => 'blueprint_handle', 'field' => ['type' => 'text', 'display' => 'Blueprint Handle', 'visibility' => 'read_only']],
                                        ['handle' => 'generated_at', 'field' => ['type' => 'date', 'display' => 'Generated At', 'time_enabled' => true, 'visibility' => 'read_only']],
                                        ['handle' => 'documented_handles', 'field' => ['type' => 'list', 'display' => 'Documented Handles', 'visibility' => 'read_only']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ])
                ->save();
        }
    }
}
