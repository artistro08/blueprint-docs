<?php

namespace Artistro08\BlueprintDocs\Generation;

use Statamic\Fields\Blueprint;

class SourceBlueprint
{
    public function __construct(
        public readonly string $type,
        public readonly string $handle,
        public readonly string $title,
        public readonly string $blueprintHandle,
        public readonly Blueprint $blueprint,
    ) {}

    public function slug(): string
    {
        return "{$this->type}-{$this->handle}-{$this->blueprintHandle}";
    }
}
