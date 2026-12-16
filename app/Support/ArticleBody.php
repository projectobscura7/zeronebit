<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Prepares the legacy long-form article body for display on single post pages.
 *
 * The interactive AI review deck rendered above the article already owns the
 * executive verdict, scorecard and rating. Older articles therefore ship their
 * own "Quick Verdict / Quick Answer / Rating" intro, which would show readers
 * two verdicts back to back. This helper removes that duplicated intro (and
 * its table-of-contents entry) while leaving the unique review prose intact.
 */
class ArticleBody
{
    /**
     * Heading texts that duplicate the review deck's verdict block.
     */
    private const DUPLICATE_HEADING_PATTERN = '/^\s*(quick\s+(verdict|answer)|rating\s*[:\-–—])/iu';

    /**
     * Render the stored article content for the single post page.
     */
    public static function forDisplay(?string $content): string
    {
        $source = trim((string) $content);

        if ($source === '') {
            return '';
        }

        $html = Str::markdown($source);

        // Cheap guard: only pay for DOM parsing when there is something to prune.
        if (!preg_match('/quick[\s-]?(verdict|answer)|rating\s*[:\-–—]/i', $html)) {
            return $html;
        }

        return self::pruneDuplicateVerdict($html) ?? $html;
    }

    /**
     * Remove the duplicated verdict intro from the rendered article HTML.
     */
    private static function pruneDuplicateVerdict(string $html): ?string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $loaded = $dom->loadHTML(
            '<?xml encoding="UTF-8"><div data-article-root>' . $html . '</div>',
            LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return null;
        }

        $root = null;
        foreach ($dom->getElementsByTagName('div') as $candidate) {
            if ($candidate instanceof DOMElement && $candidate->hasAttribute('data-article-root')) {
                $root = $candidate;
                break;
            }
        }

        if (!$root instanceof DOMElement) {
            return null;
        }

        $xpath = new DOMXPath($dom);

        // 1. Standalone "quick answer" callout boxes (never wrapper sections,
        //    which may also contain useful "key takeaways" bullets).
        foreach (iterator_to_array($xpath->query(
            './/div[contains(concat(" ", normalize-space(@class), " "), " quick-answer ")]',
            $root
        )) as $node) {
            self::removeNode($node);
        }

        // 2. Headings that introduce a duplicate verdict, plus their body copy.
        foreach (iterator_to_array($xpath->query('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6', $root)) as $heading) {
            if (!$heading instanceof DOMElement) {
                continue;
            }

            if (!preg_match(self::DUPLICATE_HEADING_PATTERN, self::normalizeText($heading->textContent))) {
                continue;
            }

            self::removeHeadingSection($heading);
        }

        // 4. Matching table-of-contents entries (they would link to removed anchors).
        foreach (iterator_to_array($xpath->query(
            './/nav[contains(@class, "toc")]//li | .//nav[contains(@class, "cpa-toc")]//li',
            $root
        )) as $item) {
            if (!$item instanceof DOMElement) {
                continue;
            }

            $link = $item->getElementsByTagName('a')->item(0);

            if ($link && preg_match(self::DUPLICATE_HEADING_PATTERN, self::normalizeText($link->textContent))) {
                self::removeNode($item);
            }
        }

        // 5. Drop table-of-contents blocks that ended up empty.
        foreach (iterator_to_array($xpath->query(
            './/nav[contains(@class, "toc")] | .//nav[contains(@class, "cpa-toc")]',
            $root
        )) as $nav) {
            if ($nav instanceof DOMElement && $nav->getElementsByTagName('li')->length === 0) {
                self::removeNode($nav);
            }
        }

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * Remove a heading and every sibling until the next heading of the same or
     * higher level, so the section body goes with it.
     */
    private static function removeHeadingSection(DOMElement $heading): void
    {
        $level = (int) substr($heading->nodeName, 1);
        $sibling = $heading->nextSibling;

        self::removeNode($heading);

        while ($sibling instanceof DOMNode) {
            $next = $sibling->nextSibling;

            if ($sibling instanceof DOMElement && preg_match('/^h([1-6])$/i', $sibling->nodeName, $matches)) {
                if ((int) $matches[1] <= $level) {
                    break;
                }
            }

            self::removeNode($sibling);
            $sibling = $next;
        }
    }

    private static function removeNode(?DOMNode $node): void
    {
        if ($node instanceof DOMNode && $node->parentNode instanceof DOMNode) {
            $node->parentNode->removeChild($node);
        }
    }

    private static function normalizeText(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
