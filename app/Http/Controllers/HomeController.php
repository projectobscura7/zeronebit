<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductGroup;
use App\Support\GearGroups;

class HomeController extends Controller
{
    private function formatType($type, string $defaultIcon): array
    {
        static $typeIcons = [
            'camera' => [
                'DSLR' => '📷', 'Mirrorless' => '⚡', 'Compact / Point-and-Shoot' => '📱',
                'Bridge / Superzoom' => '🔭', 'Action / Adventure' => '🎬', 'Medium Format' => '🖼️',
                'Cinema / Video' => '🎥', 'Instant / Film-style' => '📸',
            ],
            'lens' => [
                'Prime' => '🎯', 'Zoom' => '🔄', 'Macro' => '🔬',
                'Telephoto' => '🔭', 'Wide-angle' => '🌐', 'Standard / Normal' => '⚪',
                'Specialty (e.g. tilt-shift, fisheye)' => '✨', 'Portrait' => '👤',
            ],
            'accessory' => [
                'Bags & Cases' => '🎒', 'Tripods & Supports' => '🔧', 'Filters' => '🔘',
                'Memory Cards' => '💾', 'Lighting' => '💡', 'Audio' => '🎙️',
                'Monitors' => '🖥️', 'Stabilizers / Gimbals' => '🎥',
                'Batteries / Chargers' => '🔋', 'Cleaning & Maintenance' => '🧹',
            ],
        ];
        static $typeDescs = [
            'camera' => [
                'DSLR' => 'Optical viewfinder, robust build, vast lens ecosystems.',
                'Mirrorless' => 'Electronic viewfinder, compact body, cutting-edge autofocus.',
                'Compact / Point-and-Shoot' => 'Fixed lens, pocketable, point-and-shoot convenience.',
                'Bridge / Superzoom' => 'All-in-one zoom range, DSLR-style body, no lens swapping.',
                'Action / Adventure' => 'Rugged, waterproof, shockproof — built for the extreme.',
                'Medium Format' => 'Largest sensors, ultimate resolution for studio & landscape.',
                'Cinema / Video' => 'Professional video features, cinema lenses, high dynamic range.',
                'Instant / Film-style' => 'Vintage film aesthetics, instant prints, analog charm.',
            ],
            'lens' => [
                'Prime' => 'Fixed focal length — superior sharpness and wider apertures.',
                'Zoom' => 'Variable focal length — flexibility in one lens.',
                'Macro' => 'Extreme close-up capability for tiny subjects.',
                'Telephoto' => 'Long reach for sports, wildlife, and distant subjects.',
                'Wide-angle' => 'Expansive field of view for landscapes and architecture.',
                'Standard / Normal' => 'Natural perspective close to human vision.',
                'Specialty (e.g. tilt-shift, fisheye)' => 'Creative effects — tilt-shift, fisheye, lensbaby.',
                'Portrait' => 'Flattering focal lengths for people photography.',
            ],
            'accessory' => [
                'Bags & Cases' => 'Protect your gear with padded bags, cases & rain covers.',
                'Tripods & Supports' => 'Tripods, monopods, gimbals & mounting solutions.',
                'Filters' => 'UV, ND, polarizer — control light and protect your lens.',
                'Memory Cards' => 'Fast, reliable storage for photos and video.',
                'Lighting' => 'Speedlights, strobes, LED panels & light modifiers.',
                'Audio' => 'Microphones, recorders & audio monitoring for video.',
                'Monitors' => 'External monitors & recorders for precise focus & framing.',
                'Stabilizers / Gimbals' => 'Smooth handheld footage with motorized stabilization.',
                'Batteries / Chargers' => 'Extended power for long shoots and travel.',
                'Cleaning & Maintenance' => 'Sensor cleaners, lens wipes & protective gear.',
            ],
        ];
        static $cssKeys = [
            'camera' => [
                'DSLR' => 'dslr', 'Mirrorless' => 'mirrorless',
                'Compact / Point-and-Shoot' => 'compact', 'Bridge / Superzoom' => 'bridge',
                'Action / Adventure' => 'action', 'Medium Format' => 'medium-format',
                'Cinema / Video' => 'cinema', 'Instant / Film-style' => 'instant',
            ],
            'lens' => [
                'Prime' => 'prime', 'Zoom' => 'zoom', 'Macro' => 'macro',
                'Telephoto' => 'telephoto', 'Wide-angle' => 'wide-angle',
                'Standard / Normal' => 'standard',
                'Specialty (e.g. tilt-shift, fisheye)' => 'specialty', 'Portrait' => 'portrait',
            ],
            'accessory' => [
                'Bags & Cases' => 'bags', 'Tripods & Supports' => 'tripods',
                'Filters' => 'filters', 'Memory Cards' => 'memory-cards',
                'Lighting' => 'lighting', 'Audio' => 'audio',
                'Monitors' => 'monitors', 'Stabilizers / Gimbals' => 'gimbals',
                'Batteries / Chargers' => 'batteries', 'Cleaning & Maintenance' => 'cleaning',
            ],
        ];
        $group = $type->product_group_id === 1 ? 'camera' : ($type->product_group_id === 2 ? 'lens' : 'accessory');
        $icon = $typeIcons[$group][$type->name] ?? $defaultIcon;
        $cssKey = $cssKeys[$group][$type->name] ?? \Illuminate\Support\Str::slug($type->name);
        $desc = $type->description ?: ($typeDescs[$group][$type->name] ?? '');

        return [
            'id' => $type->id,
            'slug' => $type->slug,
            'label' => $type->name,
            'name' => $type->name,
            'icon' => $icon,
            'color' => $type->color,
            'cssKey' => $cssKey,
            'desc' => $desc,
        ];
    }

    private function formatCategory($cat): array
    {
        return [
            'id' => $cat->id,
            'slug' => $cat->slug,
            'label' => $cat->name,
            'name' => $cat->name,
            'icon' => '',
            'color' => $cat->color,
            'product_type_id' => $cat->product_type_id,
        ];
    }

    private function formatTier($tier, string $defaultIcon): array
    {
        static $tierIcons = [
            'Entry-level' => '💡', 'Mid-range' => '⚖️', 'Premium' => '💎',
            'Professional' => '👑', 'Budget' => '💰', 'Enthusiast' => '⭐',
        ];
        return [
            'id' => $tier->id,
            'slug' => $tier->slug,
            'label' => $tier->name,
            'name' => $tier->name,
            'icon' => $tierIcons[$tier->name] ?? $defaultIcon,
            'color' => $tier->color,
            'description' => '',
        ];
    }

    private function buildGroupSection(ProductGroup $group, int $index): array
    {
        $types = $group->types
            ->map(fn($t) => $this->formatType($t, '📦'))
            ->values()->toArray();

        $categories = $group->categories
            ->map(fn($c) => $this->formatCategory($c))
            ->values()->toArray();

        $tiers = $group->tiers
            ->map(fn($t) => $this->formatTier($t, '⭐'))
            ->values()->toArray();

        return array_merge([
            'slug' => $group->slug,
            'groupName' => $group->name,
            'types' => $types,
            'categories' => $categories,
            'tiers' => $tiers,
            'archiveBase' => $group->archiveUrl(),
            'reviewed' => (int) ($group->products_count ?? $group->products()->count()),
        ], GearGroups::presentation($group, $index));
    }

    private function gearLabel(array $groups): string
    {
        $names = array_map(static fn($group) => strtolower($group['groupName']), $groups);

        if (count($names) === 0) {
            return 'gear';
        }

        if (count($names) === 1) {
            return $names[0];
        }

        $last = array_pop($names);

        return implode(', ', $names) . ' & ' . $last;
    }

    public function __invoke()
    {
        $totalProducts = Product::count();

        $groups = ProductGroup::with(['types', 'categories', 'tiers'])
            ->withCount('products')
            ->orderBy('sort_order')
            ->get();

        $gearGroups = $groups->values()
            ->map(fn(ProductGroup $group, int $index) => $this->buildGroupSection($group, $index))
            ->all();

        $gearLabel = $this->gearLabel($gearGroups);
        $totalTypes = collect($gearGroups)->sum(fn($group) => count($group['types']));

        $topPicks = Product::with('productType')
            ->whereNotNull('amazon_link')
            ->where('amazon_link', '!=', '')
            ->where('rating', '>=', 4.0)
            ->latest('rating')
            ->take(5)
            ->get();

        $budgetPicks = [
            'budget' => Product::with('productType')
                ->whereNotNull('amazon_link')
                ->where('amazon_link', '!=', '')
                ->where('rating', '>=', 3.5)
                ->orderByRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(specs, \'$.price\')) AS DECIMAL(10,2)) ASC')
                ->take(6)->get(),
            'mid' => Product::with('productType')
                ->whereNotNull('amazon_link')
                ->where('amazon_link', '!=', '')
                ->where('rating', '>=', 4.0)
                ->orderByDesc('rating')
                ->take(6)->get(),
            'premium' => Product::with('productType')
                ->whereNotNull('amazon_link')
                ->where('amazon_link', '!=', '')
                ->where('rating', '>=', 4.5)
                ->latest()
                ->take(6)->get(),
        ];

        return view('home', [
            'totalProducts' => $totalProducts,
            'totalTypes' => $totalTypes,
            'gearGroups' => $gearGroups,
            'gearLabel' => $gearLabel,
            'topPicks' => $topPicks,
            'budgetPicks' => $budgetPicks,
            'latestReviews' => Product::with(['seo', 'productType'])
                ->where('rating', '>=', 3.5)
                ->latest('created_at')
                ->take(9)
                ->get(),
        ]);
    }
}
