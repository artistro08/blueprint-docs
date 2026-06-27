<?php

namespace Artistro08\BlueprintDocs\Generation;

use Statamic\Fields\Field;
use Statamic\Fields\Fields;

class FieldDocRenderer
{
    public function __construct(private StubResolver $stubs) {}

    public function renderFields(Fields $fields, int $level = 2): string
    {
        $sections = [];
        $seenConditionalDisplays = [];

        foreach ($fields->all() as $field) {
            // Conditional fields that repeat a display name already shown (e.g. an
            // "Icon" field duplicated per icon-set value) are variants of the same
            // thing — document the first and skip the rest.
            if (! empty($field->conditions())) {
                $display = mb_strtolower(trim((string) $field->display()));

                if (in_array($display, $seenConditionalDisplays, true)) {
                    continue;
                }

                $seenConditionalDisplays[] = $display;
            }

            $sections[] = $this->renderField($field, $level);
        }

        return implode("\n\n", array_filter($sections));
    }

    public function topLevelHandles(Fields $fields): array
    {
        return $fields->all()->map(fn (Field $field): string => $field->handle())->values()->all();
    }

    private function renderField(Field $field, int $level): string
    {
        $heading = str_repeat('#', min($level, 6)).' '.$this->esc((string) $field->display());
        $body = $this->stubs->render($field->type(), $this->dataFor($field));

        $out = trim($heading."\n\n".$body);

        if ($nested = $this->renderNested($field, $level)) {
            $out .= "\n\n".$nested;
        }

        return $out;
    }

    private function renderNested(Field $field, int $level): string
    {
        $fieldtype = $field->fieldtype();

        if (method_exists($fieldtype, 'flattenedSetsConfig')) {
            $sections = [];

            foreach ($fieldtype->flattenedSetsConfig() as $setHandle => $config) {
                $display = $this->esc((string) ($config['display'] ?? $setHandle));
                $setHeading = str_repeat('#', min($level + 1, 6)).' '.$display;
                $setFields = new Fields($config['fields'] ?? []);
                $sections[] = trim($setHeading."\n\n".$this->renderFields($setFields, $level + 2));
            }

            return implode("\n\n", $sections);
        }

        if (in_array($field->type(), ['grid', 'group'], true)) {
            $nestedFields = new Fields($field->get('fields', []));

            return $this->renderFields($nestedFields, $level + 1);
        }

        return '';
    }

    public function dataFor(Field $field): array
    {
        $config = $field->config();

        return [
            'display' => $this->esc((string) $field->display()),
            'handle' => $field->handle(),
            'type' => $field->type(),
            'instructions' => $this->esc((string) ($field->instructions() ?? '')),
            'container' => $this->esc((string) ($config['container'] ?? '')),
            'taxonomies' => $this->esc($this->joinList($config['taxonomies'] ?? [])),
            'collections' => $this->esc($this->joinList($config['collections'] ?? [])),
            'options' => $this->esc($this->joinOptions($config['options'] ?? [])),
            'max_files' => $config['max_files'] ?? '',
        ];
    }

    /**
     * Escape angle brackets (and ampersands) in author-supplied text so values
     * like an instruction mentioning "<title>" render as literal text instead
     * of being parsed as HTML and swallowing the rest of the document.
     */
    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function joinList(mixed $value): string
    {
        return is_array($value) ? implode(', ', $value) : (string) $value;
    }

    private function joinOptions(mixed $options): string
    {
        if (! is_array($options)) {
            return (string) $options;
        }

        return collect($options)
            ->map(fn ($label, $key): string => is_int($key) ? (string) $label : (string) $label)
            ->implode(', ');
    }
}
