<?php

namespace App\Services\Taxonomy;

use App\Models\ProductCategory;
use App\Models\ProductGroup;
use App\Models\ProductTier;
use App\Models\ProductType;

/**
 * Score-based taxonomy auto-classification.
 * Ported from CPA_Post_Creator resolution methods.
 */
class TaxonomyResolver
{
    /**
     * Resolve all taxonomy FKs for a generated product.
     * Returns [product_group_id, product_type_id, product_category_id, product_tier_id].
     */
    public function resolve(string $productType, array $data): array
    {
        $groupId = $this->resolveGroupId($productType);
        $typeSlug = match ($productType) {
            'camera' => $this->resolveCameraType($data),
            'lens' => $this->resolveLensType($data),
            'accessory' => $this->resolveAccessoryType($data),
            default => null,
        };
        $categorySlug = match ($productType) {
            'camera' => $this->resolveCameraCategory($data),
            'lens' => $this->resolveLensCategory($data),
            'accessory' => $this->resolveAccessoryCategory($data),
            default => null,
        };
        $tierSlug = match ($productType) {
            'camera' => $this->resolveCameraTier($data),
            'lens' => $this->resolveLensTier($data),
            'accessory' => $this->resolveAccessoryTier($data),
            default => null,
        };

        // Look up by name instead of slug (DB has prefixed slugs like camera-dslr)
        $typeId = null; $categoryId = null; $tierId = null;
        if ($typeSlug) {
            $typeId = ProductType::where('product_group_id', $groupId)
                ->where('name', 'like', '%' . $this->slugToSearchTerm($typeSlug) . '%')
                ->value('id');
        }
        if ($categorySlug) {
            $categoryId = ProductCategory::where('product_group_id', $groupId)
                ->where('name', 'like', '%' . $this->slugToSearchTerm($categorySlug) . '%')
                ->value('id');
        }
        if ($tierSlug) {
            $tierId = ProductTier::where('product_group_id', $groupId)
                ->where('name', 'like', '%' . $this->slugToSearchTerm($tierSlug) . '%')
                ->value('id');
        }
        return [$groupId, $typeId, $categoryId, $tierId];
    }

    private function slugToSearchTerm(string $slug): string
    {
        // Convert slug like "mirrorless-cameras" or "full-frame-mirrorless" to search term "Mirrorless"
        $slug = str_replace(['-cameras','-lenses','-accessories','camera-','lens-','acc-'], '', $slug);
        $slug = str_replace('-', ' ', $slug);
        // Take the most meaningful word
        $words = explode(' ', $slug);
        return $words[0]; // First word is usually the key identifier
    }

    public function resolveGroupId(string $type): ?int
    {
        return ProductGroup::where('slug', match ($type) {
            'camera' => 'cameras', 'lens' => 'lenses', 'accessory' => 'accessories',
            default => $type,
        })->value('id');
    }

    // ─── Camera ───────────────────────────────────────────────────────────────

    public function resolveCameraCategory(array $data): string
    {
        $explicit = $this->cameraCategoryExplicit($data);
        $text = $this->cameraContextText($data);
        $price = $this->extractPriceNumber($data['specs']['price'] ?? '');
        if ($price <= 0) $price = $this->extractCurrencyPriceNumber($text);

        // New user-level categories
        $cats = ['entry-level-beginner','enthusiast-prosumer','professional-flagship',
            'travel-adventure','vlogging-content-creation','studio-video-production',
            'specialty-niche-sports-wildlife-underwater'];
        $scores = array_fill_keys($cats, 0);

        // User level signals
        if (preg_match('/\b(entry[\s-]*level|beginner|starter|budget|affordable|cheap)\b/', $text)) $scores['entry-level-beginner'] += 6;
        if (preg_match('/\b(enthusiast|prosumer|hobbyist|mid[\s-]*range)\b/', $text)) $scores['enthusiast-prosumer'] += 6;
        if (preg_match('/\b(pro\b|professional|flagship|high[\s-]*end|top[\s-]*tier|premium)\b/', $text)) $scores['professional-flagship'] += 6;

        // Use-case signals
        if (preg_match('/\b(travel|compact|lightweight|portable|adventure|outdoor)\b/', $text)) $scores['travel-adventure'] += 6;
        if (preg_match('/\b(vlog|vlogging|content\s*creat|youtube|selfie|flip\s*screen)\b/', $text)) $scores['vlogging-content-creation'] += 6;
        if (preg_match('/\b(studio|video\s*production|cinema|film\s*making|commercial)\b/', $text)) $scores['studio-video-production'] += 6;
        if (preg_match('/\b(sport|wildlife|underwater|specialty|niche|aerial|drone|360)\b/', $text)) $scores['specialty-niche-sports-wildlife-underwater'] += 6;

        // Price-based signals
        if ($price > 0) {
            if ($price < 600) $scores['entry-level-beginner'] += 4;
            elseif ($price < 1500) $scores['enthusiast-prosumer'] += 4;
            else $scores['professional-flagship'] += 4;
        }

        if ($explicit) {
            $explicitSlug = $this->normalizeSlugLikeValue($explicit);
            if (isset($scores[$explicitSlug])) $scores[$explicitSlug] += 2;
        }

        arsort($scores);
        $winner = (string) key($scores);
        return (current($scores) > 0 && $winner !== '') ? $winner : 'enthusiast-prosumer';
    }

    public function resolveCameraType(array $data): string
    {
        $explicit = $this->cameraTypeExplicit($data);
        $text = $this->cameraContextText($data);

        $scores = [
            'aerial' => 0, 'full-frame-mirrorless' => 0, 'aps-c-mirrorless' => 0,
            'medium-format' => 0, 'dslr' => 0, 'mirrorless' => 0,
            'compact' => 0, 'bridge' => 0, 'vlogging' => 0, '360-degree' => 0,
        ];

        $boost = function (string $t, int $p) use (&$scores): void {
            if (isset($scores[$t])) $scores[$t] += $p;
        };

        // Drone/aerial signatures
        foreach (['/\baerial\b/', '/\bdrone\b/', '/\buav\b/', '/\bflight\s*time\b/',
                    '/\bautonomous\s*flight\b/', '/\bobstacle\s*avoidance\b/', '/\bpropeller\b/'] as $p) {
            if (preg_match($p, $text)) $boost('aerial', 3);
        }

        // Model family signatures
        if (preg_match('/\b(fujifilm\s+x-|canon\s+eos\s+r|nikon\s+z[0-9]|sony\s+a[0-9]|lumix\s+s|lumix\s+gh|om-?d|e-m1|e-m10)\b/', $text))
            $boost('mirrorless', 5);
        if (preg_match('/\b(nikon\s+d[0-9]{3,4}|canon\s+eos\s+(?:[0-9]{2,3}d|5d|6d)|pentax\s+k-)\b/', $text))
            $boost('dslr', 6);

        // Format signals
        if (preg_match('/\bfull\s*-?\s*frame\b/', $text)) {
            $boost('full-frame-mirrorless', 5); $boost('mirrorless', 2);
            $boost('compact', -3); $boost('bridge', -2);
        }
        if (preg_match('/\baps\s*-?\s*c\b|\bapsc\b/', $text)) {
            $boost('aps-c-mirrorless', 5); $boost('mirrorless', 2);
            $boost('dslr', -2); $boost('compact', -2);
        }
        if (preg_match('/\bmedium\s*-?\s*format\b/', $text)) {
            $boost('medium-format', 6); $boost('mirrorless', 2);
            $boost('compact', -3); $boost('dslr', -2);
        }
        if (preg_match('/\bdslr\b|\boptical\s+viewfinder\b|\bpentaprism\b|\bmirror\s+box\b/', $text)) {
            $boost('dslr', 4); $boost('mirrorless', -1);
        }
        if (preg_match('/\bmirrorless\b/', $text)) {
            $boost('mirrorless', 4); $boost('dslr', -2);
        }
        if (preg_match('/\binterchangeable\s+lens\b|\bilc\b/', $text)) {
            $boost('mirrorless', 4); $boost('compact', -4); $boost('bridge', -3); $boost('dslr', -1);
        }
        if (preg_match('/\b(e|rf|z|x|l|mft)\s*-?\s*mount\b/', $text)) {
            $boost('mirrorless', 5); $boost('dslr', -3); $boost('compact', -2);
        } elseif (preg_match('/\bmount\b/', $text)) {
            $boost('mirrorless', 1);
        }

        if (preg_match('/\b360\b|\b360-degree\b|\bdual\s+lens\b.*\bstitch\b/', $text)) $boost('360-degree', 6);
        if (preg_match('/\bvlog\b|\bvlogging\b|\bselfie\b|\bflip\s*screen\b/', $text)) $boost('vlogging', 4);
        if (preg_match('/\bbridge\b|\bsuperzoom\b|\bhigh\s+zoom\b/', $text)) $boost('bridge', 5);
        if (preg_match('/\bcompact\b|\bpoint\s*-?\s*and\s*-?\s*shoot\b|\bpocket\b|\bfixed\s+lens\b/', $text)) {
            $boost('compact', 4); $boost('mirrorless', -2);
        }

        if ($explicit) $boost($explicit, 1);

        arsort($scores);
        $winner = (string) key($scores);
        $typeSlug = (current($scores) > 0 && $winner !== '') ? $winner : ($explicit ?: 'mirrorless');

        // Map CP Agent internal type to our DB slug
        return $this->mapCameraTypeToDb($typeSlug);
    }

    public function resolveCameraTier(array $data): string
    {
        $explicit = $this->cameraTierExplicit($data);
        $text = $this->cameraContextText($data);

        $scores = ['budget-cameras' => 0, 'mid-range-cameras' => 0, 'premium-cameras' => 0];
        if ($explicit && isset($scores[$explicit])) $scores[$explicit] += 1;

        if (preg_match('/\b(entry\s*-?\s*level|budget|affordable|starter|cheap)\b/', $text))
            $scores['budget-cameras'] += 2;
        if (preg_match('/\b(mid\s*-?\s*range|enthusiast|prosumer)\b/', $text))
            $scores['mid-range-cameras'] += 3;
        if (preg_match('/\b(flagship|professional|pro\b|cinema\b|high-end|premium|8k)\b/', $text))
            $scores['premium-cameras'] += 4;

        $price = $this->extractPriceNumber($data['specs']['price'] ?? '');
        if ($price <= 0) $price = $this->extractCurrencyPriceNumber($text);
        if ($price >= 2000) $scores['premium-cameras'] += 7;
        elseif ($price >= 900) $scores['mid-range-cameras'] += 5;
        elseif ($price > 0) $scores['budget-cameras'] += 4;

        arsort($scores);
        $winner = (string) key($scores);
        return (current($scores) > 0 && $winner !== '') ? $winner : ($explicit ?: 'premium-cameras');
    }

    // ─── Lens ──────────────────────────────────────────────────────────────────

    public function resolveLensCategory(array $data): string
    {
        $explicit = $this->lensCategoryExplicit($data);
        $text = $this->lensContextText($data);
        $price = $this->extractPriceNumber($data['specs']['price'] ?? '');
        if ($price <= 0) $price = $this->extractCurrencyPriceNumber($text);

        // New user-level lens categories
        $cats = ['entry-level-beginner','enthusiast-prosumer','professional-flagship',
            'travel-lightweight','video-vlogging','wildlife-sports','studio-portrait'];
        $scores = array_fill_keys($cats, 0);

        if (preg_match('/\b(entry[\s-]*level|beginner|starter|budget|affordable)\b/', $text)) $scores['entry-level-beginner'] += 6;
        if (preg_match('/\b(enthusiast|prosumer|hobbyist|mid[\s-]*range)\b/', $text)) $scores['enthusiast-prosumer'] += 6;
        if (preg_match('/\b(pro\b|professional|flagship|high[\s-]*end|premium)\b/', $text)) $scores['professional-flagship'] += 6;

        if (preg_match('/\b(travel|lightweight|compact|portable|walk[\s-]*around)\b/', $text)) $scores['travel-lightweight'] += 6;
        if (preg_match('/\b(video|vlog|cinema|film[\s-]*making)\b/', $text)) $scores['video-vlogging'] += 6;
        if (preg_match('/\b(wildlife|sport|bird|action|fast[\s-]*moving)\b/', $text)) $scores['wildlife-sports'] += 6;
        if (preg_match('/\b(studio|portrait|product|fashion|macro)\b/', $text)) $scores['studio-portrait'] += 6;

        if ($price > 0) {
            if ($price < 400) $scores['entry-level-beginner'] += 4;
            elseif ($price < 1000) $scores['enthusiast-prosumer'] += 4;
            else $scores['professional-flagship'] += 4;
        }

        arsort($scores);
        $winner = (string) key($scores);
        return (current($scores) > 0 && $winner !== '') ? $winner : 'enthusiast-prosumer';
    }

    public function resolveLensType(array $data): string
    {
        $explicit = $this->lensTypeExplicit($data);
        $text = $this->lensContextText($data);

        $scores = [
            'prime-lenses' => 0, 'zoom-lenses' => 0, 'macro-lenses' => 0,
            'telephoto-lenses' => 0, 'wide-angle-lenses' => 0, 'specialty-lenses' => 0,
        ];
        if ($explicit && isset($scores[$explicit])) $scores[$explicit] += 1;

        if (preg_match('/\b(tilt\s*-?\s*shift|fisheye|anamorphic|cine|probe\s+lens)\b/', $text))
            $scores['specialty-lenses'] += 6;
        if (preg_match('/\bmacro\b|\b1:1\b|\bclose\s*up\b/', $text))
            $scores['macro-lenses'] += 6;
        if (preg_match('/\b(telephoto|super\s*telephoto|wildlife|sports)\b|\b(70-200|100-400|150-600)\b/', $text))
            $scores['telephoto-lenses'] += 5;
        if (preg_match('/\b(wide\s*-?\s*angle|ultra\s*-?\s*wide|landscape|architecture)\b|\b(10mm|12mm|14mm|16mm)\b/', $text))
            $scores['wide-angle-lenses'] += 5;
        if (preg_match('/\bzoom\b|\bvariable\s+aperture\b|\b(18-55|24-70|24-105|70-300)\b/', $text))
            $scores['zoom-lenses'] += 5;
        if (preg_match('/\bprime\b|\bfixed\s+focal\b|\b(35mm|50mm|85mm)\b/', $text))
            $scores['prime-lenses'] += 5;

        arsort($scores);
        $winner = (string) key($scores);
        return (current($scores) > 0 && $winner !== '') ? $winner : ($explicit ?: 'prime-lenses');
    }

    public function resolveLensTier(array $data): string
    {
        $explicit = $this->lensTierExplicit($data);
        $text = $this->lensContextText($data);

        $scores = ['budget-lenses' => 0, 'mid-range-lenses' => 0, 'premium-lenses' => 0];
        if ($explicit && isset($scores[$explicit])) $scores[$explicit] += 1;

        if (preg_match('/\b(entry\s*-?\s*level|budget|affordable|starter)\b/', $text))
            $scores['budget-lenses'] += 2;
        if (preg_match('/\b(mid\s*-?\s*range|enthusiast|prosumer)\b/', $text))
            $scores['mid-range-lenses'] += 3;
        if (preg_match('/\b(flagship|professional|pro\b|premium|g\s*master|s\s*line|l\s*series)\b/', $text))
            $scores['premium-lenses'] += 4;

        $price = $this->extractPriceNumber($data['specs']['price'] ?? '');
        if ($price <= 0) $price = $this->extractCurrencyPriceNumber($text);
        if ($price >= 1500) $scores['premium-lenses'] += 7;
        elseif ($price >= 500) $scores['mid-range-lenses'] += 5;
        elseif ($price > 0) $scores['budget-lenses'] += 4;

        arsort($scores);
        $winner = (string) key($scores);
        return (current($scores) > 0 && $winner !== '') ? $winner : ($explicit ?: 'premium-lenses');
    }

    // ─── Accessory ─────────────────────────────────────────────────────────────

    public function resolveAccessoryCategory(array $data): string
    {
        $explicit = $this->accessoryCategoryExplicit($data);
        $text = $this->accessoryContextText($data);
        $price = $this->extractPriceNumber($data['specs']['price'] ?? '');
        if ($price <= 0) $price = $this->extractCurrencyPriceNumber($text);

        // New accessory categories
        $cats = ['entry-level-budget','enthusiast-prosumer','professional-studio',
            'travel-outdoor','vlogging-content-creation','adventure-action','specialty-niche'];
        $scores = array_fill_keys($cats, 0);

        if (preg_match('/\b(entry[\s-]*level|beginner|budget|starter|cheap|affordable)\b/', $text)) $scores['entry-level-budget'] += 6;
        if (preg_match('/\b(enthusiast|prosumer|hobbyist|mid[\s-]*range)\b/', $text)) $scores['enthusiast-prosumer'] += 6;
        if (preg_match('/\b(pro\b|professional|studio|commercial|high[\s-]*end|premium)\b/', $text)) $scores['professional-studio'] += 6;

        if (preg_match('/\b(travel|outdoor|portable|lightweight|compact)\b/', $text)) $scores['travel-outdoor'] += 6;
        if (preg_match('/\b(vlog|content\s*creat|youtube|creator)\b/', $text)) $scores['vlogging-content-creation'] += 6;
        if (preg_match('/\b(adventure|action|extreme|sport|rugged|waterproof)\b/', $text)) $scores['adventure-action'] += 6;
        if (preg_match('/\b(specialty|niche|specific|unique|rare)\b/', $text)) $scores['specialty-niche'] += 6;

        if ($price > 0) {
            if ($price < 50) $scores['entry-level-budget'] += 4;
            elseif ($price < 200) $scores['enthusiast-prosumer'] += 4;
            else $scores['professional-studio'] += 4;
        }

        arsort($scores);
        $winner = (string) key($scores);
        return (current($scores) > 0 && $winner !== '') ? $winner : 'enthusiast-prosumer';
    }

    public function resolveAccessoryType(array $data): string
    {
        $explicit = $this->accessoryTypeExplicit($data);
        $text = $this->accessoryContextText($data);

        $scores = [
            'tripods' => 0, 'gimbals' => 0, 'filters' => 0, 'bags' => 0,
            'straps' => 0, 'memory-cards' => 0, 'batteries' => 0, 'lighting' => 0,
            'audio' => 0, 'monitors' => 0, 'remotes' => 0, 'cleaning' => 0,
            'cages-rigs' => 0, 'underwater' => 0, 'other' => 0,
        ];
        if ($explicit && isset($scores[$explicit])) $scores[$explicit] += 1;

        $patterns = [
            'tripods' => '/\b(tripod|monopod|ball\s*head|fluid\s*head)\b/',
            'gimbals' => '/\b(gimbal|stabilizer|stabiliser)\b/',
            'filters' => '/\b(filter|nd\s*filter|polarizer|polariser|uv\s*filter)\b/',
            'bags' => '/\b(bag|case|backpack|sling)\b/',
            'straps' => '/\b(strap|harness|wrist\s*strap)\b/',
            'memory-cards' => '/\b(memory\s*card|sd\s*card|cfexpress|xqd|micro\s*sd)\b/',
            'batteries' => '/\b(battery|charger|power\s*bank|dummy\s*battery)\b/',
            'lighting' => '/\b(light|lighting|flash|strobe|led\s*panel)\b/',
            'audio' => '/\b(audio|microphone|mic\b|lavalier|shotgun\s*mic)\b/',
            'monitors' => '/\b(monitor|field\s*monitor|recorder\s*monitor)\b/',
            'remotes' => '/\b(remote|trigger|intervalometer|wireless\s*trigger)\b/',
            'cleaning' => '/\b(cleaning|blower|lens\s*pen|microfiber|microfibre)\b/',
            'cages-rigs' => '/\b(cage|rig|matte\s*box|rail\s*system|shoulder\s*rig)\b/',
            'underwater' => '/\b(underwater|waterproof\s*housing|dive\s*housing|dome\s*port)\b/',
        ];

        foreach ($patterns as $slug => $pattern) {
            if (preg_match($pattern, $text)) $scores[$slug] += 5;
        }

        arsort($scores);
        $winner = (string) key($scores);
        return (current($scores) > 0 && $winner !== '') ? $winner : ($explicit ?: 'other');
    }

    public function resolveAccessoryTier(array $data): string
    {
        $explicit = $this->accessoryTierExplicit($data);
        $text = $this->accessoryContextText($data);

        $scores = ['budget-accessories' => 0, 'mid-range-accessories' => 0, 'premium-accessories' => 0];
        if ($explicit && isset($scores[$explicit])) $scores[$explicit] += 1;

        if (preg_match('/\b(entry\s*-?\s*level|budget|affordable|starter)\b/', $text))
            $scores['budget-accessories'] += 2;
        if (preg_match('/\b(mid\s*-?\s*range|enthusiast|prosumer)\b/', $text))
            $scores['mid-range-accessories'] += 3;
        if (preg_match('/\b(flagship|professional|pro\b|premium)\b/', $text))
            $scores['premium-accessories'] += 4;

        $price = $this->extractPriceNumber($data['specs']['price'] ?? '');
        if ($price <= 0) $price = $this->extractCurrencyPriceNumber($text);
        if ($price >= 300) $scores['premium-accessories'] += 7;
        elseif ($price >= 100) $scores['mid-range-accessories'] += 5;
        elseif ($price > 0) $scores['budget-accessories'] += 4;

        arsort($scores);
        $winner = (string) key($scores);
        return (current($scores) > 0 && $winner !== '') ? $winner : ($explicit ?: 'mid-range-accessories');
    }

    // ─── Manual Override Detection ─────────────────────────────────────────────

    public function isManualTaxonomyOverride(array $data): bool
    {
        $keys = ['taxonomy_override', 'manual_taxonomy', 'taxonomy_mode'];
        foreach ($keys as $k) {
            if (isset($data[$k]) && in_array(strtolower((string) $data[$k]), ['1', 'true', 'yes', 'manual'], true)) {
                return true;
            }
        }
        return false;
    }

    // ─── Price Extraction ──────────────────────────────────────────────────────

    public function extractPriceNumber(mixed $raw): float
    {
        if (is_float($raw) || is_int($raw)) return (float) $raw;
        if (is_array($raw)) $raw = implode(' ', $raw);
        $raw = (string) $raw;

        $cleaned = str_replace(',', '', $raw);
        if (preg_match('/\$?\s*([0-9]+(?:\.[0-9]{1,2})?)/', $cleaned, $m)) {
            return (float) $m[1];
        }
        return 0.0;
    }

    public function extractCurrencyPriceNumber(string $text): float
    {
        $haystack = str_replace(',', '', strtolower($text));
        if (preg_match('/(?:\$|usd|eur|gbp|inr|rs\.?|aed)\s*([0-9]{2,6}(?:\.[0-9]{1,2})?)/i', $haystack, $m))
            return (float) $m[1];
        if (preg_match('/([0-9]{2,6}(?:\.[0-9]{1,2})?)\s*(?:usd|eur|gbp|inr|aed)\b/i', $haystack, $m))
            return (float) $m[1];
        return 0.0;
    }

    // ─── Explicit value helpers ────────────────────────────────────────────────

    private function cameraCategoryExplicit(array $data): string
    {
        foreach (['camera_category', 'category', 'gear_category', 'item_category', 'product_category'] as $key) {
            $slug = $this->normalizeCameraCategory($data[$key] ?? '');
            if ($slug !== '') return $slug;
        }
        return '';
    }

    private function cameraTypeExplicit(array $data): string
    {
        foreach (['camera_type', 'type', 'gear_type', 'item_type', 'product_type'] as $key) {
            $slug = $this->normalizeCameraType($data[$key] ?? '');
            if ($slug !== '') return $slug;
        }
        return '';
    }

    private function cameraTierExplicit(array $data): string
    {
        foreach (['camera_tier', 'tier', 'price_tier'] as $key) {
            $slug = $this->normalizeCameraTier($data[$key] ?? '');
            if ($slug !== '') return $slug;
        }
        return '';
    }

    private function lensCategoryExplicit(array $data): string
    {
        foreach (['lens_category', 'category', 'gear_category', 'item_category', 'product_category'] as $key) {
            $slug = $this->normalizeLensCategory($data[$key] ?? '');
            if ($slug !== '') return $slug;
        }
        return '';
    }

    private function lensTypeExplicit(array $data): string
    {
        foreach (['lens_type', 'type', 'gear_type', 'item_type', 'product_type'] as $key) {
            $slug = $this->normalizeLensType($data[$key] ?? '');
            if ($slug !== '') return $slug;
        }
        return '';
    }

    private function lensTierExplicit(array $data): string
    {
        foreach (['lens_tier', 'tier', 'price_tier'] as $key) {
            $slug = $this->normalizeLensTier($data[$key] ?? '');
            if ($slug !== '') return $slug;
        }
        return '';
    }

    private function accessoryCategoryExplicit(array $data): string
    {
        foreach (['accessory_category', 'category', 'gear_category', 'item_category', 'product_category'] as $key) {
            $slug = $this->normalizeAccessoryCategory($data[$key] ?? '');
            if ($slug !== '') return $slug;
        }
        return '';
    }

    private function accessoryTypeExplicit(array $data): string
    {
        foreach (['accessory_type', 'type', 'gear_type', 'item_type', 'product_type'] as $key) {
            $slug = $this->normalizeAccessoryType($data[$key] ?? '');
            if ($slug !== '') return $slug;
        }
        return '';
    }

    private function accessoryTierExplicit(array $data): string
    {
        foreach (['accessory_tier', 'tier', 'price_tier'] as $key) {
            $slug = $this->normalizeAccessoryTier($data[$key] ?? '');
            if ($slug !== '') return $slug;
        }
        return '';
    }

    // ─── Normalizers ───────────────────────────────────────────────────────────

    private function normalizeCameraCategory(mixed $value): string
    {
        return $this->normalizeFromMap($value, [
            'full-frame' => 'full-frame-cameras', 'full-frame-cameras' => 'full-frame-cameras',
            'fullframe' => 'full-frame-cameras', 'ff' => 'full-frame-cameras',
            'aps-c' => 'aps-c-cameras', 'aps-c-cameras' => 'aps-c-cameras',
            'apsc' => 'aps-c-cameras', 'crop-sensor' => 'aps-c-cameras',
            'medium-format' => 'medium-format-cameras', 'medium-format-cameras' => 'medium-format-cameras',
            'vlogging' => 'vlogging-cameras', 'vlogging-cameras' => 'vlogging-cameras',
            'vlog' => 'vlogging-cameras', 'creator' => 'vlogging-cameras',
            'aerial' => 'aerial-cameras', 'aerial-cameras' => 'aerial-cameras',
            'drone' => 'aerial-cameras',
            '360' => '360-cameras', '360-degree' => '360-cameras', '360-cameras' => '360-cameras',
        ]);
    }

    private function normalizeCameraType(mixed $value): string
    {
        return $this->normalizeFromMap($value, [
            'dslr' => 'dslr-cameras', 'dslr-cameras' => 'dslr-cameras',
            'mirrorless' => 'mirrorless-cameras', 'mirrorless-cameras' => 'mirrorless-cameras',
            'compact' => 'compact-cameras', 'compact-cameras' => 'compact-cameras',
            'point-and-shoot' => 'compact-cameras',
        ]);
    }

    private function normalizeCameraTier(mixed $value): string
    {
        return $this->normalizeFromMap($value, [
            'budget' => 'budget-cameras', 'budget-camera' => 'budget-cameras', 'budget-cameras' => 'budget-cameras',
            'mid-range' => 'mid-range-cameras', 'midrange' => 'mid-range-cameras', 'mid-range-cameras' => 'mid-range-cameras',
            'premium' => 'premium-cameras', 'premium-camera' => 'premium-cameras', 'premium-cameras' => 'premium-cameras',
        ]);
    }

    private function normalizeLensCategory(mixed $value): string
    {
        return $this->normalizeFromMap($value, [
            'wide-angle' => 'wide-angle-lenses', 'wide-angle-lenses' => 'wide-angle-lenses',
            'wide' => 'wide-angle-lenses', 'ultra-wide' => 'wide-angle-lenses',
            'standard' => 'standard-lenses', 'standard-lenses' => 'standard-lenses',
            'normal' => 'standard-lenses',
            'telephoto' => 'telephoto-lenses', 'telephoto-lenses' => 'telephoto-lenses',
            'super-telephoto' => 'super-telephoto-lenses', 'super-telephoto-lenses' => 'super-telephoto-lenses',
            'super-tele' => 'super-telephoto-lenses',
            'macro' => 'macro-lenses', 'macro-lenses' => 'macro-lenses',
        ]);
    }

    private function normalizeLensType(mixed $value): string
    {
        return $this->normalizeFromMap($value, [
            'prime' => 'prime-lenses', 'prime-lenses' => 'prime-lenses',
            'zoom' => 'zoom-lenses', 'zoom-lenses' => 'zoom-lenses',
            'macro' => 'macro-lenses', 'macro-lenses' => 'macro-lenses',
            'telephoto' => 'telephoto-lenses', 'telephoto-lenses' => 'telephoto-lenses',
            'wide-angle' => 'wide-angle-lenses', 'wide-angle-lenses' => 'wide-angle-lenses',
            'specialty' => 'specialty-lenses', 'specialty-lenses' => 'specialty-lenses',
        ]);
    }

    private function normalizeLensTier(mixed $value): string
    {
        return $this->normalizeFromMap($value, [
            'budget' => 'budget-lenses', 'budget-lens' => 'budget-lenses', 'budget-lenses' => 'budget-lenses',
            'mid-range' => 'mid-range-lenses', 'midrange' => 'mid-range-lenses', 'mid-range-lenses' => 'mid-range-lenses',
            'premium' => 'premium-lenses', 'premium-lens' => 'premium-lenses', 'premium-lenses' => 'premium-lenses',
        ]);
    }

    private function normalizeAccessoryCategory(mixed $value): string
    {
        return $this->normalizeFromMap($value, [
            'tripods' => 'tripods', 'tripod' => 'tripods', 'monopod' => 'tripods',
            'gimbals' => 'gimbals', 'gimbal' => 'gimbals', 'stabilizer' => 'gimbals',
            'bags' => 'bags', 'bag' => 'bags', 'case' => 'bags', 'cases' => 'bags',
            'backpack' => 'bags', 'sling' => 'bags',
            'filters' => 'filters', 'filter' => 'filters', 'nd' => 'filters', 'polarizer' => 'filters',
            'lighting' => 'lighting', 'light' => 'lighting', 'flash' => 'lighting',
            'strobe' => 'lighting', 'led' => 'lighting',
            'audio' => 'audio', 'microphone' => 'audio', 'microphones' => 'audio',
            'mic' => 'audio', 'lavalier' => 'audio',
            'batteries' => 'batteries', 'battery' => 'batteries', 'charger' => 'batteries',
            'power-bank' => 'batteries', 'power' => 'batteries',
            'memory' => 'memory', 'memory-card' => 'memory', 'memory-cards' => 'memory',
            'sd-card' => 'memory', 'cfexpress' => 'memory', 'xqd' => 'memory',
            'cables' => 'cables', 'cable' => 'cables', 'adapter' => 'cables', 'adapters' => 'cables',
            'hdmi' => 'cables', 'usb' => 'cables', 'usb-c' => 'cables', 'card-reader' => 'cables',
        ]);
    }

    private function normalizeAccessoryType(mixed $value): string
    {
        return $this->normalizeFromMap($value, [
            'tripods' => 'tripods', 'tripod' => 'tripods', 'monopod' => 'tripods',
            'gimbals' => 'gimbals', 'gimbal' => 'gimbals', 'stabilizer' => 'gimbals',
            'filters' => 'filters', 'filter' => 'filters',
            'bags' => 'bags', 'bag' => 'bags', 'case' => 'bags',
            'straps' => 'straps', 'strap' => 'straps', 'harness' => 'straps',
            'memory-cards' => 'memory-cards', 'memory' => 'memory-cards', 'sd' => 'memory-cards',
            'batteries' => 'batteries', 'battery' => 'batteries', 'charger' => 'batteries',
            'lighting' => 'lighting', 'light' => 'lighting', 'flash' => 'lighting', 'strobe' => 'lighting',
            'audio' => 'audio', 'mic' => 'audio', 'microphone' => 'audio',
            'monitors' => 'monitors', 'monitor' => 'monitors',
            'remotes' => 'remotes', 'remote' => 'remotes', 'trigger' => 'remotes',
            'cleaning' => 'cleaning', 'cleaner' => 'cleaning',
            'cages-rigs' => 'cages-rigs', 'cage' => 'cages-rigs', 'rig' => 'cages-rigs',
            'underwater' => 'underwater', 'diving' => 'underwater',
            'other' => 'other',
        ]);
    }

    private function normalizeAccessoryTier(mixed $value): string
    {
        return $this->normalizeFromMap($value, [
            'budget' => 'budget-accessories', 'entry-level' => 'budget-accessories', 'budget-accessories' => 'budget-accessories',
            'mid-range' => 'mid-range-accessories', 'midrange' => 'mid-range-accessories',
            'mid-range-accessories' => 'mid-range-accessories', 'enthusiast' => 'mid-range-accessories',
            'premium' => 'premium-accessories', 'premium-accessories' => 'premium-accessories',
            'pro' => 'premium-accessories', 'flagship' => 'premium-accessories',
        ]);
    }

    // ─── Context text ──────────────────────────────────────────────────────────

    private function cameraContextText(array $data): string
    {
        return $this->buildContextText($data);
    }

    private function lensContextText(array $data): string
    {
        return $this->buildContextText($data);
    }

    private function accessoryContextText(array $data): string
    {
        return $this->buildContextText($data);
    }

    private function buildContextText(array $data): string
    {
        $parts = [
            (string) ($data['title'] ?? ''),
            (string) ($data['subtitle'] ?? ''),
            (string) ($data['content'] ?? ''),
            (string) ($data['focus_keyword'] ?? ''),
        ];
        if (!empty($data['specs']) && is_array($data['specs'])) {
            foreach ($data['specs'] as $k => $v) {
                $parts[] = (string) $k;
                if (is_scalar($v)) $parts[] = (string) $v;
            }
        }
        return strtolower(strip_tags(implode(' ', $parts)));
    }

    // ─── Utility ───────────────────────────────────────────────────────────────

    private function normalizeFromMap(mixed $value, array $map): string
    {
        $slug = $this->normalizeSlugLikeValue($value);
        return $slug !== '' ? ($map[$slug] ?? '') : '';
    }

    private function normalizeSlugLikeValue(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }
        $str = strtolower(trim((string) $value));
        if ($str === '') return '';
        $str = preg_replace('/[^a-z0-9-]+/', '-', $str) ?: '';
        return trim($str, '-');
    }

    private function mapCameraTypeToDb(string $cpaType): string
    {
        return match ($cpaType) {
            'dslr' => 'dslr-cameras',
            'mirrorless', 'full-frame-mirrorless', 'aps-c-mirrorless', 'medium-format' => 'mirrorless-cameras',
            'compact' => 'compact-cameras',
            'bridge' => 'compact-cameras',
            'vlogging' => 'mirrorless-cameras',
            'aerial' => 'aerial-cameras',
            '360-degree' => 'compact-cameras',
            default => 'mirrorless-cameras',
        };
    }
}
