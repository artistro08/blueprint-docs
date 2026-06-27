<?php

namespace Artistro08\BlueprintDocs\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Statamic\Support\Str;

class TableOfContents
{
    /**
     * Add stable ids to the h2/h3 headings in a block of HTML and return the
     * rewritten HTML alongside a flat, in-document-order table of contents.
     *
     * @return array{html: string, items: array<int, array{level: int, text: string, id: string}>}
     */
    public static function generate(string $html): array
    {
        if (trim($html) === '') {
            return ['html' => $html, 'items' => []];
        }

        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"?><div id="blueprint-docs-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        $root = $dom->getElementsByTagName('div')->item(0);

        if (! $root) {
            return ['html' => $html, 'items' => []];
        }

        $items = [];
        $used = [];

        foreach ((new DOMXPath($dom))->query('//h2 | //h3 | //h4') as $heading) {
            /** @var DOMElement $heading */
            $text = trim($heading->textContent);

            if ($text === '') {
                continue;
            }

            $id = self::uniqueSlug($text, $used);
            $heading->setAttribute('id', $id);

            $items[] = [
                'level' => (int) substr($heading->nodeName, 1),
                'text' => $text,
                'id' => $id,
            ];
        }

        self::wrapSections($dom, $root);

        return ['html' => self::innerHtml($root), 'items' => $items];
    }

    /**
     * Wrap each heading and the content that follows it into nested section
     * containers so they can be visually distinguished: every h2 (and the
     * content up to the next h2) becomes a .doc-section, and every h3 within
     * it becomes a nested .doc-subsection.
     */
    private static function wrapSections(DOMDocument $dom, DOMElement $root): void
    {
        $children = iterator_to_array($root->childNodes);

        foreach ($children as $child) {
            $root->removeChild($child);
        }

        $section = null;
        $subsection = null;

        foreach ($children as $node) {
            if ($node->nodeName === 'h2') {
                $section = $dom->createElement('div');
                $section->setAttribute('class', 'doc-section');
                $section->appendChild($node);
                $root->appendChild($section);
                $subsection = null;
            } elseif ($node->nodeName === 'h3' && $section !== null) {
                $subsection = $dom->createElement('div');
                $subsection->setAttribute('class', 'doc-subsection');
                $subsection->appendChild($node);
                $section->appendChild($subsection);
            } elseif ($subsection !== null) {
                $subsection->appendChild($node);
            } elseif ($section !== null) {
                $section->appendChild($node);
            } else {
                $root->appendChild($node);
            }
        }
    }

    /**
     * @param  array<int, string>  $used
     */
    private static function uniqueSlug(string $text, array &$used): string
    {
        $base = Str::slug($text) ?: 'section';
        $slug = $base;
        $suffix = 2;

        while (in_array($slug, $used, true)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        $used[] = $slug;

        return $slug;
    }

    private static function innerHtml(DOMElement $root): string
    {
        $html = '';

        foreach ($root->childNodes as $child) {
            $html .= $root->ownerDocument->saveHTML($child);
        }

        return $html;
    }
}
