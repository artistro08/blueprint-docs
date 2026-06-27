<?php

namespace Artistro08\BlueprintDocs\Tests\Unit;

use Artistro08\BlueprintDocs\Support\TableOfContents;
use Artistro08\BlueprintDocs\Tests\TestCase;

class TableOfContentsTest extends TestCase
{
    public function test_extracts_h2_and_h3_in_document_order(): void
    {
        $html = '<h1>Title</h1><h2>Featured Image</h2><h3>Hero</h3><h2>Body</h2>';

        $result = TableOfContents::generate($html);

        $this->assertSame([
            ['level' => 2, 'text' => 'Featured Image', 'id' => 'featured-image'],
            ['level' => 3, 'text' => 'Hero', 'id' => 'hero'],
            ['level' => 2, 'text' => 'Body', 'id' => 'body'],
        ], $result['items']);
    }

    public function test_adds_matching_ids_to_headings_in_html(): void
    {
        $result = TableOfContents::generate('<h2>Featured Image</h2><p>x</p>');

        $this->assertStringContainsString('id="featured-image"', $result['html']);
        $this->assertStringContainsString('<p>x</p>', $result['html']);
    }

    public function test_includes_h4_headings(): void
    {
        $result = TableOfContents::generate('<h2>Field</h2><h3>Block</h3><h4>Nested</h4>');

        $this->assertSame([2, 3, 4], array_column($result['items'], 'level'));
        $this->assertSame('Nested', $result['items'][2]['text']);
        $this->assertStringContainsString('id="nested"', $result['html']);
    }

    public function test_h1_is_not_included(): void
    {
        $result = TableOfContents::generate('<h1>Title</h1><h2>Body</h2>');

        $this->assertCount(1, $result['items']);
        $this->assertSame('Body', $result['items'][0]['text']);
    }

    public function test_duplicate_headings_get_unique_ids(): void
    {
        $result = TableOfContents::generate('<h2>Content</h2><h3>Content</h3>');

        $this->assertSame('content', $result['items'][0]['id']);
        $this->assertSame('content-2', $result['items'][1]['id']);
    }

    public function test_wraps_h2_and_h3_into_nested_sections(): void
    {
        $html = '<h2>Field</h2><p>about</p><h3>Block</h3><p>detail</p>';

        $result = TableOfContents::generate($html);

        $this->assertStringContainsString('class="doc-section"', $result['html']);
        $this->assertStringContainsString('class="doc-subsection"', $result['html']);

        // The h3 subsection and its content nest inside the h2 section.
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"?><div>'.$result['html'].'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $section = (new \DOMXPath($dom))->query('//div[@class="doc-section"]')->item(0);
        $this->assertNotNull($section);
        $this->assertSame(1, (new \DOMXPath($dom))->query('.//div[@class="doc-subsection"]', $section)->length);
        $this->assertStringContainsString('detail', $section->textContent);
    }

    public function test_content_before_first_heading_stays_top_level(): void
    {
        $result = TableOfContents::generate('<h1>Overview</h1><h2>Field</h2><p>x</p>');

        // The h1 is not wrapped in a section.
        $this->assertStringContainsString('<h1>Overview</h1>', $result['html']);
        $this->assertStringNotContainsString('doc-section"><h1', str_replace(' ', '', $result['html']));
    }

    public function test_empty_html_returns_empty_toc(): void
    {
        $result = TableOfContents::generate('');

        $this->assertSame('', $result['html']);
        $this->assertSame([], $result['items']);
    }
}
