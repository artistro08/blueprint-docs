<?php

namespace Artistro08\BlueprintDocs\Tests\Unit;

use Artistro08\BlueprintDocs\Generation\StubResolver;
use Artistro08\BlueprintDocs\Tests\TestCase;

class StubResolverTest extends TestCase
{
    public function test_renders_known_type_and_fills_placeholders(): void
    {
        $out = (new StubResolver)->render('assets', [
            'display' => 'Featured Image',
            'container' => 'media',
            'instructions' => 'Used on cards.',
        ]);

        $this->assertStringContainsString('**Featured Image**', $out);
        $this->assertStringContainsString('media asset browser', $out);
        $this->assertStringContainsString('Used on cards.', $out);
    }

    public function test_missing_placeholders_become_empty(): void
    {
        $out = (new StubResolver)->render('text', ['display' => 'Title']);

        $this->assertStringNotContainsString('{instructions}', $out);
        $this->assertStringContainsString('**Title**', $out);
    }

    public function test_unknown_type_falls_back_to_default(): void
    {
        $out = (new StubResolver)->render('colour_picker', ['display' => 'Brand Colour']);

        $this->assertStringContainsString('**Brand Colour**', $out);
        $this->assertStringContainsString('field', $out);
    }

    public function test_override_path_wins_over_addon_path(): void
    {
        $dir = sys_get_temp_dir().'/bp-stubs-'.uniqid();
        mkdir($dir, 0777, true);
        file_put_contents($dir.'/text.md', 'OVERRIDDEN {display}');

        $resolver = new StubResolver($dir);

        $this->assertSame($dir.'/text.md', $resolver->stubPathFor('text'));
        $this->assertSame('OVERRIDDEN Hello', $resolver->render('text', ['display' => 'Hello']));

        unlink($dir.'/text.md');
        rmdir($dir);
    }
}
