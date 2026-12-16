<?php

namespace App\Services\Seo;

use App\Models\Product;

class SeoScorer
{
    /**
     * 9-factor SEO audit matching CP Agent scoring.
     * Max score: 100 (15+15+10+20+10+10+10+10+10 = 110, capped at 100)
     */
    public function score(Product $product): int
    {
        $score = 0;
        $seo = $product->seo;
        $content = (string) ($product->content ?? '');

        // 15 pts — SEO title length 45-60 chars
        if ($seo && !empty($seo->title)) {
            $len = mb_strlen($seo->title);
            if ($len >= 45 && $len <= 60) $score += 15;
            elseif ($len >= 30 && $len <= 70) $score += 8; // partial credit
        }

        // 15 pts — Meta description 140-160 chars
        if ($seo && !empty($seo->description)) {
            $len = mb_strlen($seo->description);
            if ($len >= 140 && $len <= 160) $score += 15;
            elseif ($len >= 100 && $len <= 180) $score += 8;
        }

        // 10 pts — Focus keyword valid (exists + in title or content)
        if ($seo && !empty($seo->focus_keyword)) {
            $kw = $seo->focus_keyword;
            $inTitle = !empty($seo->title) && stripos($seo->title, $kw) !== false;
            $inContent = stripos($content, $kw) !== false;
            if ($inTitle && $inContent) $score += 10;
            elseif ($inTitle || $inContent) $score += 5;
        }

        // 20 pts — Content word count (type-specific targets)
        if (!empty($content)) {
            $wordCount = str_word_count(strip_tags($content));
            $target = match ($product->type) {
                'camera', 'lens' => 750,
                'accessory' => 500,
                default => 600,
            };
            if ($wordCount >= $target) $score += 20;
            elseif ($wordCount >= $target * 0.5) $score += max(5, (int) (20 * $wordCount / $target));
        }

        // 10 pts — H2 count >= 3
        if (!empty($content)) {
            $h2Count = preg_match_all('/<h2\b/i', $content);
            if ($h2Count >= 3) $score += 10;
            elseif ($h2Count >= 1) $score += 4;
        }

        // 10 pts — Internal links >= 3
        if (!empty($content)) {
            $linkCount = substr_count($content, '<a href');
            if ($linkCount >= 3) $score += 10;
            elseif ($linkCount >= 1) $score += 4;
        }

        // 10 pts — Images with alt text
        if (!empty($content)) {
            $imagesWithAlt = $this->countImagesWithAlt($content);
            $totalImages = max(1, substr_count($content, '<img'));
            $altRatio = $imagesWithAlt / $totalImages;
            if ($altRatio >= 0.9 && $imagesWithAlt >= 2) $score += 10;
            elseif ($imagesWithAlt >= 1) $score += 5;
        } elseif (!empty($product->thumbnail_url)) {
            $score += 5; // at least has thumbnail
        }

        // 10 pts — FAQ pairs >= 2
        $faqPairs = $this->countFaqPairs($content);
        if ($faqPairs >= 2) $score += 10;
        elseif ($faqPairs >= 1) $score += 5;

        // 10 pts — Schema type hint set (JSON-LD or schema in pipeline)
        if ($product->pipeline && !empty($product->pipeline->schema_type_hint)) {
            $score += 10;
        } elseif ($seo && !empty($seo->pillar_content)) {
            $score += 5; // has some structured content
        }

        return min($score, 100);
    }

    public function recalculate(Product $product): int
    {
        $score = $this->score($product);
        $product->seo()->updateOrCreate(
            ['product_id' => $product->id],
            ['seo_score' => $score]
        );
        return $score;
    }

    public function suggestions(Product $product): array
    {
        $suggestions = [];
        $seo = $product->seo;
        $content = (string) ($product->content ?? '');
        $currentScore = $this->score($product);

        if (!$seo || empty($seo->focus_keyword)) {
            $suggestions[] = ['action' => 'Add a focus keyword', 'points' => '+10 pts', 'priority' => 'high'];
        }
        if (!$seo || empty($seo->title) || mb_strlen($seo->title) < 45) {
            $suggestions[] = ['action' => 'SEO title too short — aim for 45-60 characters', 'points' => '+15 pts', 'priority' => 'high'];
        }
        if (!$seo || empty($seo->description) || mb_strlen($seo->description) < 140) {
            $suggestions[] = ['action' => 'Meta description too short — aim for 140-160 characters', 'points' => '+15 pts', 'priority' => 'high'];
        }
        if (empty($content) || str_word_count(strip_tags($content)) < 500) {
            $suggestions[] = ['action' => 'Content too short — write 750+ words for products', 'points' => '+20 pts', 'priority' => 'high'];
        }
        if (empty($content) || preg_match_all('/<h2\b/i', $content) < 3) {
            $suggestions[] = ['action' => 'Add 3+ H2 headings to structure content', 'points' => '+10 pts', 'priority' => 'medium'];
        }
        if (empty($content) || substr_count($content, '<a href') < 3) {
            $suggestions[] = ['action' => 'Add 3+ internal links in content', 'points' => '+10 pts', 'priority' => 'medium'];
        }
        if (empty($content) || $this->countImagesWithAlt($content) < 2) {
            $suggestions[] = ['action' => 'Add images with descriptive alt text', 'points' => '+10 pts', 'priority' => 'medium'];
        }
        if ($this->countFaqPairs($content) < 2) {
            $suggestions[] = ['action' => 'Add FAQ section with 2+ Q&A pairs', 'points' => '+10 pts', 'priority' => 'low'];
        }
        if (!$product->pipeline || empty($product->pipeline->schema_type_hint)) {
            $suggestions[] = ['action' => 'Set schema type hint in pipeline', 'points' => '+10 pts', 'priority' => 'low'];
        }

        // Sort by priority
        $priorityOrder = ['high' => 0, 'medium' => 1, 'low' => 2];
        usort($suggestions, fn($a, $b) => $priorityOrder[$a['priority']] <=> $priorityOrder[$b['priority']]);

        return $suggestions;
    }

    public function buildPostAudit(Product $product): array
    {
        $score = $this->score($product);
        $seo = $product->seo;
        $content = (string) ($product->content ?? '');

        return [
            'score' => $score,
            'grade' => match (true) {
                $score >= 80 => 'A',
                $score >= 65 => 'B',
                $score >= 50 => 'C',
                $score >= 35 => 'D',
                default => 'F',
            },
            'word_count' => str_word_count(strip_tags($content)),
            'h2_count' => (int) preg_match_all('/<h2\b/i', $content),
            'internal_links' => substr_count($content, '<a href'),
            'images_with_alt' => $this->countImagesWithAlt($content),
            'faq_pairs' => $this->countFaqPairs($content),
            'has_focus_keyword' => $seo && !empty($seo->focus_keyword),
            'has_schema' => $product->pipeline && !empty($product->pipeline->schema_type_hint),
            'title_length' => $seo ? mb_strlen($seo->title ?? '') : 0,
            'description_length' => $seo ? mb_strlen($seo->description ?? '') : 0,
            'issues' => $this->suggestions($product),
        ];
    }

    // ─── Content analysis helpers ──────────────────────────────────────────────

    private function countFaqPairs(string $content): int
    {
        // Match H3 followed by P (typical FAQ pattern)
        return (int) preg_match_all('/<h3\b[^>]*>.*?<\/h3>\s*<p\b[^>]*>.*?<\/p>/is', $content);
    }

    private function countImagesWithAlt(string $content): int
    {
        $count = 0;
        if (preg_match_all('/<img\b[^>]*alt="([^"]*)"[^>]*>/i', $content, $matches)) {
            foreach ($matches[1] as $alt) {
                if (trim($alt) !== '') $count++;
            }
        }
        return $count;
    }
}
