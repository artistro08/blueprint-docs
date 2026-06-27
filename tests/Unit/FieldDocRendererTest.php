<?php

namespace Artistro08\BlueprintDocs\Tests\Unit;

use Artistro08\BlueprintDocs\Generation\FieldDocRenderer;
use Artistro08\BlueprintDocs\Generation\StubResolver;
use Artistro08\BlueprintDocs\Tests\TestCase;
use Statamic\Facades\Fieldset;
use Statamic\Fields\Fields;

class FieldDocRendererTest extends TestCase
{
    private function renderer(): FieldDocRenderer
    {
        return new FieldDocRenderer(new StubResolver);
    }

    public function test_renders_flat_fields_with_headings(): void
    {
        $fields = new Fields([
            ['handle' => 'title', 'field' => ['type' => 'text', 'display' => 'Title']],
            ['handle' => 'body', 'field' => ['type' => 'markdown', 'display' => 'Body']],
        ]);

        $md = $this->renderer()->renderFields($fields);

        $this->assertStringContainsString('## Title', $md);
        $this->assertStringContainsString('## Body', $md);
        $this->assertStringContainsString('**Title**', $md);
    }

    public function test_renders_bard_sets_and_nested_fields(): void
    {
        $fields = new Fields([
            ['handle' => 'builder', 'field' => [
                'type' => 'bard',
                'display' => 'Page Builder',
                'sets' => [
                    'hero' => [
                        'display' => 'Hero',
                        'fields' => [
                            ['handle' => 'heading', 'field' => ['type' => 'text', 'display' => 'Heading']],
                        ],
                    ],
                ],
            ]],
        ]);

        $md = $this->renderer()->renderFields($fields);

        $this->assertStringContainsString('## Page Builder', $md);
        $this->assertStringContainsString('### Hero', $md);
        $this->assertStringContainsString('#### Heading', $md);
    }

    public function test_renders_grouped_bard_sets(): void
    {
        $fields = new Fields([
            ['handle' => 'builder', 'field' => [
                'type' => 'bard',
                'display' => 'Builder',
                'sets' => [
                    'main' => [
                        'sets' => [
                            'quote' => [
                                'display' => 'Quote',
                                'fields' => [
                                    ['handle' => 'text', 'field' => ['type' => 'textarea', 'display' => 'Text']],
                                ],
                            ],
                        ],
                    ],
                ],
            ]],
        ]);

        $md = $this->renderer()->renderFields($fields);

        $this->assertStringContainsString('### Quote', $md);
        $this->assertStringContainsString('#### Text', $md);
    }

    public function test_resolves_fieldset_import_in_set_fields(): void
    {
        Fieldset::make('shared')->setContents([
            'fields' => [
                ['handle' => 'subtitle', 'field' => ['type' => 'text', 'display' => 'Subtitle']],
            ],
        ])->save();

        $fields = new Fields([
            ['handle' => 'builder', 'field' => [
                'type' => 'replicator',
                'display' => 'Blocks',
                'sets' => [
                    'block' => [
                        'display' => 'Block',
                        'fields' => [
                            ['import' => 'shared'],
                        ],
                    ],
                ],
            ]],
        ]);

        $md = $this->renderer()->renderFields($fields);

        $this->assertStringContainsString('#### Subtitle', $md);
    }

    public function test_conditional_fields_with_repeated_display_are_documented_once(): void
    {
        $fields = new Fields([
            ['handle' => 'icon_set', 'field' => ['type' => 'select', 'display' => 'Icon Set', 'options' => ['a' => 'A', 'b' => 'B']]],
            ['handle' => 'icon_a', 'field' => ['type' => 'icon', 'display' => 'Icon', 'if' => ['icon_set' => 'equals a']]],
            ['handle' => 'icon_b', 'field' => ['type' => 'icon', 'display' => 'Icon', 'if' => ['icon_set' => 'equals b']]],
        ]);

        $md = $this->renderer()->renderFields($fields);

        // The controlling field is kept; the repeated conditional "Icon" appears once.
        $this->assertStringContainsString('## Icon Set', $md);
        $this->assertSame(1, preg_match_all('/^## Icon$/m', $md));
    }

    public function test_escapes_angle_brackets_in_instructions(): void
    {
        $fields = new Fields([
            ['handle' => 'seo_title', 'field' => ['type' => 'text', 'display' => 'Title Override', 'instructions' => 'Overrides the <title> tag.']],
        ]);

        $md = $this->renderer()->renderFields($fields);

        $this->assertStringContainsString('&lt;title&gt;', $md);
        $this->assertStringNotContainsString('<title>', $md);
    }

    public function test_top_level_handles(): void
    {
        $fields = new Fields([
            ['handle' => 'title', 'field' => ['type' => 'text']],
            ['handle' => 'body', 'field' => ['type' => 'markdown']],
        ]);

        $this->assertSame(['title', 'body'], $this->renderer()->topLevelHandles($fields));
    }
}
