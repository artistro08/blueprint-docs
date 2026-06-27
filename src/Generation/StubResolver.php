<?php

namespace Artistro08\BlueprintDocs\Generation;

class StubResolver
{
    private string $addonPath;

    public function __construct(private ?string $overridePath = null)
    {
        $this->addonPath = __DIR__.'/../../resources/stubs/fieldtypes';
    }

    public function stubPathFor(string $type): string
    {
        foreach ([$this->overridePath, $this->addonPath] as $base) {
            if ($base !== null && is_file($base.'/'.$type.'.md')) {
                return $base.'/'.$type.'.md';
            }
        }

        return $this->addonPath.'/_default.md';
    }

    public function render(string $type, array $data): string
    {
        $template = file_get_contents($this->stubPathFor($type));

        $replaced = preg_replace_callback('/\{(\w+)\}/', function (array $match) use ($data): string {
            return (string) ($data[$match[1]] ?? '');
        }, $template);

        return trim($replaced);
    }
}
