<?php

namespace App\Services\Content;

/**
 * Filters and enriches tags for SEO rankability.
 * Ported from CPA_Post_Creator::prepare_rankable_tags().
 */
class TagPreparator
{
    /**
     * Prepare rankable tag slugs from AI output. Ensures min 8, max 16 tags.
     */
    public function prepare(array $rawTags, array $data): array
    {
        $seen = [];
        $tags = [];

        foreach ($rawTags as $rawTag) {
            $slug = $this->slugify((string) $rawTag);
            if (!$this->isRankable($slug)) continue;
            if (isset($seen[$slug])) continue;
            $seen[$slug] = true;
            $tags[] = $slug;
        }

        // If too few rankable tags, synthesize from focus keyword context
        if (count($tags) < 8) {
            foreach ($this->synthesize($data) as $candidate) {
                if (isset($seen[$candidate])) continue;
                $seen[$candidate] = true;
                $tags[] = $candidate;
                if (count($tags) >= 16) break;
            }
        }

        return array_slice($tags, 0, 16);
    }

    // ─── Synthesize long-tail tags from data ───────────────────────────────────

    private function synthesize(array $data): array
    {
        $focus = $this->slugify((string) ($data['focus_keyword'] ?? ''));
        $slug  = $this->slugify((string) ($data['slug'] ?? ''));
        $title = $this->slugify((string) ($data['title'] ?? ''));

        $candidates = [];
        $push = function (string $candidate) use (&$candidates): void {
            $candidate = $this->slugify($candidate);
            if ($candidate !== '') $candidates[] = $candidate;
        };

        if ($focus !== '') {
            $push($focus);
            $push('is-' . $focus . '-worth-it');
            $push('should-you-buy-' . $focus);
            $push($focus . '-buying-guide-' . date('Y'));
            $push('best-' . $focus . '-for-beginners');
            $push('best-' . $focus . '-for-content-creators');
            $push($focus . '-vs-competitors');
            $push($focus . '-for-travel-photography');
        }

        if ($slug !== '' && $slug !== $focus) {
            $push($slug . '-review-and-buying-guide');
            $push('is-' . $slug . '-good-for-beginners');
        }

        if ($title !== '' && $title !== $focus && $title !== $slug) {
            $push($title . '-for-buyer-comparison');
        }

        // Deduplicate and filter
        $out = [];
        $seen = [];
        foreach ($candidates as $candidate) {
            if (!$this->isRankable($candidate)) continue;
            if (isset($seen[$candidate])) continue;
            $seen[$candidate] = true;
            $out[] = $candidate;
        }
        return $out;
    }

    // ─── Rankability check ────────────────────────────────────────────────────

    private function isRankable(string $slug): bool
    {
        if ($slug === '') return false;

        // Must have at least 3 words (at least 2 hyphens)
        if (substr_count($slug, '-') < 2) return false;

        $tokens = array_values(array_filter(explode('-', $slug), fn($t) => $t !== ''));
        if (count($tokens) < 3) return false;

        // Block generic slugs
        $blocked = [
            'camera', 'lens', 'dslr', 'mirrorless', 'camera-review', 'lens-review',
            'best-camera', 'best-lens', 'pros-and-cons', 'key-features',
            'video-capabilities', 'autofocus-performance-and-handling',
            'optical-quality-and-image-performance',
        ];
        if (in_array($slug, $blocked, true)) return false;

        // Must contain at least one query-intent token
        $intentTokens = [
            'for', 'vs', 'under', 'worth', 'buying', 'buy', 'best', 'compare', 'comparison',
            'guide', 'should', 'beginner', 'beginners', 'travel', 'wedding', 'portrait',
            'wildlife', 'sports', 'street', 'landscape', 'video', 'vlogging', 'budget',
            'low', 'light',
        ];
        foreach ($tokens as $token) {
            if (in_array($token, $intentTokens, true)) return true;
        }

        return false;
    }

    // ─── Utility ───────────────────────────────────────────────────────────────

    private function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        if ($value === '') return '';
        $value = preg_replace('/[^a-z0-9\s-]+/', '', $value) ?: '';
        $value = preg_replace('/[\s]+/', '-', trim($value)) ?: '';
        return trim($value, '-');
    }
}
