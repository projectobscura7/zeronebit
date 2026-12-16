<?php

namespace App\Services\Content;

/**
 * Ensures focus keyword appears in title, SEO title, slug, excerpt, and content.
 * Ported from CPA_Post_Creator::enforce_keyword_requirements().
 */
class KeywordEnforcer
{
    /**
     * Enforce focus keyword placement across all fields.
     */
    public function enforce(array $data, string $postType = 'camera'): array
    {
        $focus = $this->normalizeFocusKeyword(
            (string) ($data['focus_keyword'] ?? ''),
            (string) ($data['slug'] ?? ''),
            (string) ($data['title'] ?? ''),
            $postType
        );

        if ($focus === '') return $data;

        $focusLower = strtolower($focus);

        // Title
        $title = (string) ($data['title'] ?? '');
        if ($title === '') $title = ucwords($focus);
        if (stripos($title, $focusLower) === false && !$this->containsFocusCoreIdentifier($title, $focus)) {
            $title = ucwords($focus) . ': ' . $title;
        }
        $data['title'] = $this->truncate($title, 120);

        // SEO Title
        $seoTitle = (string) ($data['seo_title'] ?? '');
        if ($seoTitle === '') $seoTitle = $data['title'];
        if (stripos($seoTitle, $focusLower) === false && !$this->containsFocusCoreIdentifier($seoTitle, $focus)) {
            $seoTitle = ucwords($focus) . ': ' . $seoTitle;
        }
        $data['seo_title'] = $this->truncate($seoTitle, 60);

        // Slug
        $slug = (string) ($data['slug'] ?? '');
        $focusSlug = strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', $focus), '-'));
        if ($slug === '' || !str_starts_with($slug, $focusSlug)) {
            $slug = $focusSlug;
        }
        $data['slug'] = $this->truncate($slug, 60);

        // Excerpt
        $excerpt = (string) ($data['excerpt'] ?? '');
        if ($excerpt === '') {
            $excerpt = $this->trimWords(strip_tags((string) ($data['content'] ?? '')), 28);
        }
        $excerptHead = strtolower(mb_substr($excerpt, 0, 60));
        if (!str_contains($excerptHead, $focusLower)) {
            $excerpt = ucwords($focus) . ' - ' . $excerpt;
        }
        $data['excerpt'] = $this->truncate(trim($excerpt), 155);

        // Content
        $content = (string) ($data['content'] ?? '');
        $content = $this->enforceInContent($content, $focus);
        $data['content'] = $content;
        $data['focus_keyword'] = $focus;

        return $data;
    }

    // ─── Focus keyword normalization ──────────────────────────────────────────

    private function normalizeFocusKeyword(string $focus, string $slug, string $title, string $postType): string
    {
        $focus = trim(preg_replace('/\s+/', ' ', strtolower($focus)) ?: '');
        if ($this->isValidLength($focus)) return $focus;

        if ($slug !== '') {
            $candidate = trim(str_replace('-', ' ', $slug));
            $candidate = $this->fitLength($candidate);
            if ($this->isValidLength($candidate)) return $candidate;
        }

        $fromTitle = strtolower(strip_tags($title));
        $fromTitle = preg_replace('/[^a-z0-9\s-]+/i', ' ', $fromTitle) ?: '';
        $fromTitle = trim(preg_replace('/\s+/', ' ', $fromTitle) ?: '');
        $fromTitle = $this->fitLength($fromTitle);
        if ($this->isValidLength($fromTitle)) return $fromTitle;

        return match ($postType) {
            'camera' => 'best camera buying guide',
            'lens' => 'best lens buying guide',
            'accessory', 'accessories' => 'best camera accessories buying guide',
            default => 'best photography buying guide',
        };
    }

    private function isValidLength(string $keyword): bool
    {
        $parts = array_values(array_filter(explode(' ', trim($keyword)), fn($w) => $w !== ''));
        return count($parts) >= 3 && count($parts) <= 7;
    }

    private function fitLength(string $keyword): string
    {
        $parts = array_values(array_filter(explode(' ', trim($keyword)), fn($w) => $w !== ''));
        if (count($parts) > 7) $parts = array_slice($parts, 0, 7);
        if (count($parts) < 3) return '';
        return implode(' ', $parts);
    }

    // ─── Core identifier matching ─────────────────────────────────────────────

    private function containsFocusCoreIdentifier(string $title, string $focus): bool
    {
        $titleTokens = $this->tokenize($title);
        $focusTokens = $this->tokenize($focus);
        if (count($titleTokens) < 2 || count($focusTokens) < 2) return false;

        $stopTokens = [
            'for', 'vs', 'under', 'with', 'without', 'in', 'review', 'guide',
            'buyers', 'buying', 'best', 'top', 'camera', 'cameras', 'lens', 'lenses',
            'action', 'compact', 'mirrorless', 'dslr',
        ];

        $core = [];
        foreach ($focusTokens as $token) {
            if (in_array($token, $stopTokens, true)) break;
            $core[] = $token;
            if (count($core) >= 4) break;
        }
        if (count($core) < 2) return false;

        $first = array_slice($core, 0, 2);
        $maxStart = count($titleTokens) - count($first);
        for ($i = 0; $i <= $maxStart; $i++) {
            if (array_slice($titleTokens, $i, count($first)) === $first) return true;
        }
        return false;
    }

    private function tokenize(string $text): array
    {
        $text = strtolower(strip_tags($text));
        $text = preg_replace('/[^a-z0-9\s-]+/i', ' ', $text) ?: '';
        $text = preg_replace('/\s+/', ' ', trim($text)) ?: '';
        if ($text === '') return [];
        $parts = preg_split('/\s+/', $text) ?: [];
        return array_values(array_filter($parts, fn($w) => $w !== ''));
    }

    // ─── Content enforcement ──────────────────────────────────────────────────

    private function enforceInContent(string $content, string $focus): string
    {
        if (trim($content) === '' || trim($focus) === '') return $content;

        $focusLower = strtolower($focus);

        // Ensure focus keyword appears in first 100 chars
        $openingText = strtolower(mb_substr(strip_tags($content), 0, 100));
        if (!str_contains($openingText, $focusLower)) {
            $content = '<p>Looking for <strong>' . htmlspecialchars(ucwords($focus)) . '</strong>? Our in-depth review covers everything you need to know before making a purchase decision.</p>' . "\n\n" . ltrim($content);
        }

        // Ensure focus keyword appears in at least one H2
        if (!preg_match('/<h2\b[^>]*>[^<]*' . preg_quote($focus, '/') . '[^<]*<\/h2>/i', $content)) {
            if (preg_match('/<h2\b([^>]*)>(.*?)<\/h2>/is', $content)) {
                $content = preg_replace_callback(
                    '/<h2\b([^>]*)>(.*?)<\/h2>/is',
                    function (array $m) use ($focus): string {
                        $attrs = (string) ($m[1] ?? '');
                        $inner = trim(strip_tags((string) ($m[2] ?? '')));
                        $inner = $inner !== '' ? $inner . ' - ' . ucwords($focus) : ucwords($focus);
                        return '<h2' . $attrs . '>' . htmlspecialchars($inner) . '</h2>';
                    },
                    $content,
                    1
                ) ?: $content;
            } else {
                $content .= "\n\n<h2>" . htmlspecialchars(ucwords($focus)) . "</h2>\n<p>This section explains how " . htmlspecialchars($focus) . " performs in practical, buyer-focused scenarios.</p>";
            }
        }

        // Ensure FAQ contains focus keyword
        if (!$this->hasFocusInFaq($content, $focus)) {
            if (preg_match('/<h3\b[^>]*>(.*?)<\/h3>\s*<p\b[^>]*>(.*?)<\/p>/is', $content)) {
                $faqPatched = false;
                $content = preg_replace_callback(
                    '/<h3\b([^>]*)>(.*?)<\/h3>\s*<p\b([^>]*)>(.*?)<\/p>/is',
                    function (array $m) use ($focus, &$faqPatched): string {
                        if ($faqPatched) return $m[0];
                        $q = trim(strip_tags((string) ($m[2] ?? '')));
                        $a = trim(strip_tags((string) ($m[4] ?? '')));
                        if (stripos($q, strtolower($focus)) === false) $q = 'Is ' . $focus . ' worth it?';
                        if (stripos($a, strtolower($focus)) === false) $a .= ' For ' . $focus . ', the right choice depends on your budget, workflow, and required features.';
                        $faqPatched = true;
                        return '<h3' . (string) ($m[1] ?? '') . '>' . htmlspecialchars($q) . '</h3><p' . (string) ($m[3] ?? '') . '>' . htmlspecialchars($a) . '</p>';
                    },
                    $content,
                    1
                ) ?: $content;
            } else {
                $content .= "\n\n<h2 id='faq'>Frequently Asked Questions</h2>\n<h3>Is " . htmlspecialchars($focus) . " worth it?</h3>\n<p>" . htmlspecialchars(ucwords($focus)) . " is worth considering when you need dependable performance for your specific workflow and budget. The right pick depends on measurable specs, usability, and long-term value instead of marketing claims alone.</p>";
            }
        }

        return $content;
    }

    private function hasFocusInFaq(string $content, string $focus): bool
    {
        $focusLower = strtolower(trim($focus));
        if ($focusLower === '') return true;

        if (preg_match_all('/<h3\b[^>]*>(.*?)<\/h3>\s*<p\b[^>]*>(.*?)<\/p>/is', $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $pair) {
                $q = strtolower(strip_tags((string) ($pair[1] ?? '')));
                $a = strtolower(strip_tags((string) ($pair[2] ?? '')));
                if (str_contains($q, $focusLower) && str_contains($a, $focusLower)) return true;
            }
        }
        return false;
    }

    // ─── Utility ───────────────────────────────────────────────────────────────

    private function truncate(string $text, int $max): string
    {
        $text = trim($text);
        return mb_strlen($text) <= $max ? $text : trim(mb_substr($text, 0, $max));
    }

    private function trimWords(string $text, int $wordCount): string
    {
        $words = preg_split('/\s+/', trim(strip_tags($text)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return implode(' ', array_slice($words, 0, $wordCount));
    }
}
