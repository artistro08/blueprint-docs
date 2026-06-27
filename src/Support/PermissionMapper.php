<?php

namespace Artistro08\BlueprintDocs\Support;

use InvalidArgumentException;

class PermissionMapper
{
    public static function for(string $sourceType, string $handle): string
    {
        return match ($sourceType) {
            'collection' => "view {$handle} entries",
            'taxonomy' => "view {$handle} terms",
            'navigation' => "view {$handle} nav",
            'global' => "edit {$handle} globals",
            'asset_container' => "view {$handle} assets",
            'form' => "view {$handle} form submissions",
            'user' => 'view users',
            default => throw new InvalidArgumentException("Unknown source type [{$sourceType}]."),
        };
    }
}
