<?php

namespace Artistro08\BlueprintDocs\Tests\Unit;

use Artistro08\BlueprintDocs\Support\PermissionMapper;
use Artistro08\BlueprintDocs\Tests\TestCase;
use InvalidArgumentException;

class PermissionMapperTest extends TestCase
{
    public function test_maps_each_source_type_to_permission(): void
    {
        $this->assertSame('view pages entries', PermissionMapper::for('collection', 'pages'));
        $this->assertSame('view topics terms', PermissionMapper::for('taxonomy', 'topics'));
        $this->assertSame('view footer nav', PermissionMapper::for('navigation', 'footer'));
        $this->assertSame('edit settings globals', PermissionMapper::for('global', 'settings'));
        $this->assertSame('view media assets', PermissionMapper::for('asset_container', 'media'));
        $this->assertSame('view contact form submissions', PermissionMapper::for('form', 'contact'));
        $this->assertSame('view users', PermissionMapper::for('user', 'user'));
    }

    public function test_throws_on_unknown_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PermissionMapper::for('widget', 'x');
    }
}
