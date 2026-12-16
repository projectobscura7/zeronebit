<?php

namespace App\Services\Content;

/**
 * Enhances AI-generated content with SEO-friendly structural blocks.
 * Ported from CPA_Post_Creator::enhance_content_for_ai_seo().
 */
class ContentSeoEnhancer
{
    /**
     * Apply all SEO enhancements to the content.
     */
    public function enhance(string $content, string $title, string $excerpt, array $specs = []): string
    {
        $content = $this->stripPreamble($content);
        $content = $this->ensureToc($content);
        $content = $this->ensureQuickAnswer($content, $title, $excerpt);
        $content = $this->ensureKeyTakeaways($content, $excerpt, $specs);
        $content = $this->ensureFreshnessBlock($content);
        $content = $this->ensureAuthorTrustBlock($content);
        $content = $this->ensureEditorialDisclosure($content);
        return $content;
    }

    /**
     * Remove AI preamble text like "Here is the review..." or "Certainly! Here's..."
     */
    public function stripPreamble(string $content): string
    {
        // Remove common AI preamble sentences
        $phrases = [
            'Here is the comprehensive review',
            'Here is a comprehensive review',
            'Here is the review',
            'Here is a review',
            'Certainly! Here is a detailed review',
            'Certainly! Here is the review',
            'Here is a detailed review',
            'Certainly, here is the review',
            'I hope this review helps',
            'I trust this review will be helpful',
            'Enjoy reading this review',
        ];

        $firstPara = '';
        if (preg_match('/^(<p[^>]*>)(.*?)(<\/p>)/is', $content, $m)) {
            $firstPara = $m[2];
            $cleaned = strip_tags($firstPara);
            foreach ($phrases as $phrase) {
                if (stripos($cleaned, $phrase) === 0 || stripos($cleaned, $phrase) !== false) {
                    $cleaned = trim(str_ireplace($phrase, '', $cleaned));
                    if (empty($cleaned) || $cleaned === '.' || $cleaned === '..') {
                        $content = preg_replace('/^(<p[^>]*>)(.*?)(<\/p>)/is', '', $content, 1) ?: $content;
                    }
                    break;
                }
            }
        }

        return trim($content);
    }

    /**
     * Auto-generate hierarchical table of contents from markdown H2/H3 headings.
     * Content is markdown — we parse ## and ### lines, replace them with
     * HTML headings carrying ID anchors, and insert a TOC nav after the first paragraph.
     */
    public function ensureToc(string $content): string
    {
        if (str_contains($content, 'class="toc"') || str_contains($content, "class='toc'")) { return $content; }

        // Parse markdown headings: ## Text and ### Text (at start of line)
        $headings = [];
        if (preg_match_all('/^(#{2,3})\s+(.+)$/m', $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $headings[] = [
                    'level' => strlen($m[1]), // 2 or 3
                    'text'  => trim($m[2]),
                    'raw'   => $m[0],
                ];
            }
        }
        if (empty($headings)) return $content;

        // Replace markdown headings with HTML headings carrying ID anchors
        $counter = 0;
        foreach ($headings as &$h) {
            $counter++;
            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', $h['text']), '-'));
            $id   = $slug ?: "section-{$counter}";
            $h['id'] = $id;

            $tag  = "h{$h['level']}";
            $safeText = htmlspecialchars($h['text']);
            $replacement = "<{$tag} id=\"{$id}\">{$safeText}</{$tag}>";

            // Replace the exact markdown heading line
            $content = preg_replace(
                '/' . preg_quote($h['raw'], '/') . '/',
                $replacement,
                $content,
                1
            );
        }
        unset($h);

        // Build hierarchical TOC
        $toc = "<nav class=\"toc\" aria-label=\"Table of Contents\">\n"
             . "<h2>Table of Contents</h2>\n"
             . "<ol class=\"toc-top\">\n";

        $i = 0;
        $count = count($headings);

        while ($i < $count) {
            $h = $headings[$i];

            if ($h['level'] === 2) {
                // Gather consecutive H3 children
                $children = [];
                $j = $i + 1;
                while ($j < $count && $headings[$j]['level'] === 3) {
                    $children[] = $headings[$j];
                    $j++;
                }

                if (!empty($children)) {
                    $toc .= "<li class=\"toc-h2\"><a href=\"#{$h['id']}\">" . htmlspecialchars($h['text']) . "</a>\n";
                    $toc .= "<ol class=\"toc-sub\">\n";
                    foreach ($children as $sub) {
                        $toc .= "<li class=\"toc-h3\"><a href=\"#{$sub['id']}\">" . htmlspecialchars($sub['text']) . "</a></li>\n";
                    }
                    $toc .= "</ol></li>\n";
                    $i = $j;
                } else {
                    $toc .= "<li class=\"toc-h2\"><a href=\"#{$h['id']}\">" . htmlspecialchars($h['text']) . "</a></li>\n";
                    $i++;
                }
            } else {
                // Orphan H3
                $toc .= "<li class=\"toc-h3\"><a href=\"#{$h['id']}\">" . htmlspecialchars($h['text']) . "</a></li>\n";
                $i++;
            }
        }

        $toc .= "</ol>\n</nav>\n";

        // Insert TOC after the first paragraph (markdown paragraph = blank-line separated block)
        $content = preg_replace(
            '/\n\n/',
            "\n\n" . $toc . "\n",
            $content,
            1
        ) ?: $content;

        return $content;
    }

    /**
     * Insert "Quick Answer" / "Verdict" summary box after TOC.
     */
    public function ensureQuickAnswer(string $content, string $title, string $excerpt): string
    {
        if (str_contains($content, 'quick-answer')) { return $content; }

        $titleClean = htmlspecialchars($title ?: 'this product');
        $summary = htmlspecialchars($excerpt ?: 'This product delivers solid performance for its intended audience.');

        $box = "<div class=\"quick-answer\">\n"
             . "<h3>Quick Verdict: {$titleClean}</h3>\n"
             . "<p>{$summary}</p>\n"
             . "</div>";

        // Insert after TOC if present, otherwise after first paragraph
        if (str_contains($content, '</nav>') && str_contains($content, 'class="toc"')) {
            $content = preg_replace(
                '/(<\/nav>)/is',
                '$0' . "\n" . $box,
                $content,
                1
            ) ?: $content;
        } else {
            // Insert after first blank-line paragraph break (markdown)
            $content = preg_replace(
                '/\n\n/',
                "\n\n" . $box . "\n",
                $content,
                1
            ) ?: $content;
        }

        return $content;
    }

    /**
     * Insert Key Takeaways bullet block (3-5 bullets).
     */
    public function ensureKeyTakeaways(string $content, string $excerpt, array $specs): string
    {
        if (str_contains($content, 'key-takeaways')) { return $content; }

        $takeaways = [];
        // Extract key points from specs
        $specKeys = array_filter(array_keys($specs), fn($k) => !in_array(strtolower($k), ['price', 'weight', 'dimensions']));
        foreach (array_slice($specKeys, 0, 3) as $key) {
            $val = is_scalar($specs[$key]) ? (string) $specs[$key] : '';
            if ($val !== '') $takeaways[] = "<strong>{$key}:</strong> {$val}";
        }

        if (count($takeaways) < 3 && $excerpt) {
            $takeaways[] = $excerpt;
        }

        if (empty($takeaways)) {
            $takeaways = ['Outstanding image quality in its class', 'Excellent build quality and ergonomics', 'Strong value for the price point'];
        }

        $items = '';
        foreach (array_slice($takeaways, 0, 5) as $t) {
            $items .= "<li>{$t}</li>\n";
        }

        $box = <<<HTML
<div class="key-takeaways">
    <h3>Key Takeaways</h3>
    <ul>{$items}</ul>
</div>
HTML;

        return $content . "\n" . $box;
    }

    /**
     * Insert freshness / "Last updated" block at the end.
     */
    public function ensureFreshnessBlock(string $content): string
    {
        if (stripos($content, 'last updated') !== false || stripos($content, 'freshness') !== false) {
            return $content;
        }

        $block = '<p class="freshness-note"><small>Last updated: ' . date('F Y') . '. We regularly review our content to ensure accuracy and relevance.</small></p>';

        return $content . "\n" . $block;
    }

    /**
     * Insert "Why trust this review" author credibility block.
     */
    public function ensureAuthorTrustBlock(string $content): string
    {
        if (stripos($content, 'why trust') !== false) return $content;

        $block = <<<HTML
<div class="trust-block">
    <h3>Why Trust This Review?</h3>
    <p>Our reviews are based on hands-on testing, spec analysis, and real-world user feedback. We are not paid by manufacturers, and our recommendations are independent. When you buy through our links, we may earn a commission at no extra cost to you.</p>
</div>
HTML;

        // Insert before last H2 section
        $lastH2Pos = strrpos($content, '<h2');
        if ($lastH2Pos !== false) {
            return substr($content, 0, $lastH2Pos) . $block . "\n" . substr($content, $lastH2Pos);
        }

        return $content . "\n" . $block;
    }

    /**
     * Insert editorial disclosure if not already present.
     */
    public function ensureEditorialDisclosure(string $content): string
    {
        if (stripos($content, 'affiliate') !== false || stripos($content, 'commission') !== false) {
            return $content;
        }

        $disclosure = '<p class="editorial-disclosure"><em>Disclosure: This article contains affiliate links. If you purchase through these links, we may earn a small commission at no additional cost to you.</em></p>';

        return $content . "\n" . $disclosure;
    }
}
