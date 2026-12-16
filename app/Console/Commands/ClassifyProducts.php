<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductGroup;
use App\Models\ProductTier;
use App\Models\ProductType;
use Illuminate\Console\Command;

class ClassifyProducts extends Command
{
    protected $signature = 'app:classify-products';
    protected $description = 'Auto-classify all products into groups, types, categories, and tiers';

    public function handle(): int
    {
        $this->info("Auto-classifying products...\n");

        $groups   = ProductGroup::with('types', 'categories', 'tiers')->get()->keyBy('slug');
        $products = Product::all();

        $classified = ['group' => 0, 'type' => 0, 'category' => 0, 'tier' => 0];
        $total = $products->count();
        $bar = $this->output->createProgressBar($total);
        $unmatched = [];

        foreach ($products as $product) {
            // Determine group
            $groupSlug = match ($product->type) {
                'camera' => 'cameras', 'lens' => 'lenses', 'accessory' => 'accessories',
                default  => null,
            };
            $group = $groups[$groupSlug] ?? null;
            if (!$group) { $bar->advance(); continue; }

            $product->product_group_id = $group->id;
            $classified['group']++;

            $text = $product->title . ' ' . ($product->brand ?? '') . ' ' . ($product->content ?? '');
            $specs = $product->specs ?? [];

            // Match type
            $type = $this->match($text, $specs, $this->typeKeywords($groupSlug), $group->types);
            if ($type) {
                $product->product_type_id = $type->id;
                $classified['type']++;
            }

            // Match category
            $cat = $this->match($text, $specs, $this->categoryKeywords($groupSlug), $group->categories);
            if ($cat) {
                $product->product_category_id = $cat->id;
                $classified['category']++;
            }

            // Match tier
            $tier = $this->matchTier($text, $specs, $product->brand, $group->tiers);
            if ($tier) {
                $product->product_tier_id = $tier->id;
                $classified['tier']++;
            }

            if (!$type && !$cat && !$tier) {
                $unmatched[] = "[{$product->type}] {$product->title}";
            }

            $product->save();
            $bar->advance();
        }

        $bar->finish();
        echo "\n\n";

        $this->table(['Level', 'Classified'], [
            ['Group',     "{$classified['group']}/{$total}"],
            ['Type',      "{$classified['type']}/{$total}"],
            ['Category',  "{$classified['category']}/{$total}"],
            ['Tier',      "{$classified['tier']}/{$total}"],
        ]);

        if (count($unmatched) > 0 && count($unmatched) <= 20) {
            $this->warn("\nUnmatched products:");
            foreach ($unmatched as $u) $this->line("  - $u");
        } elseif (count($unmatched) > 20) {
            $this->warn("\n" . count($unmatched) . " products couldn't be fully matched.");
        }

        return Command::SUCCESS;
    }

    private function match(string $text, array $specs, array $keywords, $collection): mixed
    {
        $needles = [];
        foreach ($keywords as $slug => $kws) {
            foreach ($kws as $kw) {
                if (stripos($text, $kw) !== false) {
                    $needles[$slug] = ($needles[$slug] ?? 0) + 1;
                }
            }
        }
        // Check specs values too
        foreach ($specs as $key => $val) {
            if (!is_string($val)) continue;
            foreach ($keywords as $slug => $kws) {
                foreach ($kws as $kw) {
                    if (stripos($key.$val, $kw) !== false) {
                        $needles[$slug] = ($needles[$slug] ?? 0) + 2; // specs are stronger signal
                    }
                }
            }
        }
        if (empty($needles)) return null;
        arsort($needles);
        $bestSlug = array_key_first($needles);
        return $collection->firstWhere('slug', $bestSlug);
    }

    private function matchTier(string $text, array $specs, ?string $brand, $tiers): mixed
    {
        // Price-based: check specs for price value
        $price = null;
        foreach (['price', 'price_range'] as $k) {
            if (!empty($specs[$k]) && is_string($specs[$k])) {
                $price = $specs[$k];
                break;
            }
        }
        if ($price) {
            // Extract dollar amount
            preg_match('/\$?([\d,]+)/', $price, $m);
            $amount = isset($m[1]) ? (int) str_replace(',', '', $m[1]) : null;
            if ($amount) {
                // Map to tier by group type
                if ($amount <= 500)  return $tiers->firstWhere('slug', $tiers->first()->slug); // cheapest tier
                if ($amount <= 1500) return $tiers->skip(1)->first() ?? $tiers->first();
                if ($amount <= 3000) return $tiers->skip(2)->first() ?? $tiers->last();
                return $tiers->last(); // most expensive tier
            }
        }

        // Brand-based fallback for cameras
        $proBrands   = ['leica', 'hasselblad', 'phase one'];
        $premBrands  = ['sony', 'canon', 'nikon', 'fujifilm', 'panasonic', 'sigma', 'tamron'];
        $budgetBrands = ['ricoh', 'pentax', 'samyang', 'rokinon', '7artisans', 'ttartisan', 'meike'];

        $ltext = strtolower($text . ' ' . ($brand ?? ''));
        foreach ($proBrands as $b)   if (stripos($ltext, $b) !== false) return $tiers->last();
        foreach ($budgetBrands as $b) if (stripos($ltext, $b) !== false) return $tiers->first();

        // Keyword-based
        $tierHints = [
            'budget'     => ['budget', 'affordable', 'entry-level', 'beginner', 'cheap', 'value'],
            'mid-range'  => ['mid-range', 'enthusiast', 'mid range', 'intermediate'],
            'premium'    => ['premium', 'pro-grade', 'semi-pro', 'advanced', 'weather-sealed', 'weather sealed'],
            'professional' => ['professional', 'flagship', 'pro-level', 'pro level', 'studio-grade'],
        ];
        $scores = [];
        foreach ($tierHints as $tierSlug => $kws) {
            foreach ($kws as $kw) {
                if (stripos($ltext, $kw) !== false) {
                    $scores[$tierSlug] = ($scores[$tierSlug] ?? 0) + 1;
                }
            }
        }
        if (empty($scores)) return $tiers->skip(1)->first() ?? $tiers->first(); // default mid-range
        arsort($scores);
        $bestSlug = array_key_first($scores);
        return $tiers->firstWhere('slug', $bestSlug);
    }

    private function typeKeywords(string $group): array
    {
        return match ($group) {
            'cameras' => [
                'camera-dslr'      => ['dslr', 'digital slr', 'pentaprism', 'optical viewfinder', 'eos rebel', 'eos 5d', 'eos 6d', 'eos 90d', 'eos 7d', 'd850', 'd780', 'd7500', 'd5600', 'd3500', 'k-3', 'k-1', 'k-70'],
                'camera-mirrorless' => ['mirrorless', 'alpha a', 'a7', 'a9', 'a1', 'eos r', 'eos m', 'z6', 'z7', 'z8', 'z9', 'zf', 'z50', 'x-t', 'x-e', 'x-h', 'x-pro', 'x-a', 'lumix s', 'lumix g', 'gfx', 'x1d'],
                'camera-compact'    => ['compact', 'point and shoot', 'point-and-shoot', 'pocket', 'cyber-shot', 'powershot', 'coolpix', 'x100', 'gr ii', 'gr iii', 'rx100', 'lx100', 'tz', 'zs', 'lumix dmc'],
                'camera-action'     => ['action cam', 'gopro', 'osmo action', 'insta360', 'akaso', 'brave', 'rugged', 'waterproof', 'helmet'],
                'camera-360'        => ['360 camera', '360°', 'theta', 'qoocam', 'insta360', 'gear 360', 'spherical', 'vr camera'],
            ],
            'lenses' => [
                'lens-prime'      => ['prime', 'fixed focal', 'pancake', 'f/1.', 'f/2.', 'f/0.', 'nifty fifty'],
                'lens-zoom'       => ['zoom', 'mm-', 'mm f/', 'telephoto zoom', 'wide zoom', 'standard zoom', 'all-in-one'],
                'lens-macro'      => ['macro', '1:1', 'magnification', 'close-up lens', 'close up lens'],
                'lens-tilt-shift' => ['tilt-shift', 'tilt shift', 'perspective control', 'pce', 'ts-e'],
                'lens-fisheye'    => ['fisheye', 'fish-eye', 'fish eye', '180°', 'circular fisheye'],
            ],
            'accessories' => [
                'accessory-tripods'    => ['tripod', 'monopod', 'ball head', 'tripod head', 'gorillapod', 'travel tripod', 'carbon fiber'],
                'accessory-filters'    => ['filter', 'nd filter', 'polarizer', 'cpl', 'uv filter', 'nd8', 'nd64', 'variable nd'],
                'accessory-bags'       => ['bag', 'backpack', 'sling', 'case', 'messenger', 'holster', 'roller'],
                'accessory-cards'      => ['memory card', 'sd card', 'cfexpress', 'microsd', 'cf card', 'xqd', 'v90', 'v60', 'uhs-ii'],
                'accessory-batteries'  => ['battery', 'charger', 'power bank', 'grip', 'battery grip', 'np-f', 'lp-e', 'en-el'],
            ],
            default => [],
        };
    }

    private function categoryKeywords(string $group): array
    {
        return match ($group) {
            'cameras' => [
                'camera-full-frame'    => ['full-frame', 'full frame', '35mm', '36x24', 'a7', 'a9', 'a1', 'eos r5', 'eos r6', 'eos r8', 'eos r3', 'eos 5d', 'eos 6d', 'z6', 'z7', 'z8', 'z9', 'zf', 'd850', 'd780', 'lumix s', 'leica sl', 'leica m', 'leica q'],
                'camera-aps-c'         => ['aps-c', 'aps c', 'crop sensor', 'dx format', 'a6', 'zv-e10', 'eos r7', 'eos r10', 'eos r50', 'eos r100', 'eos 90d', 'eos 7d', 'z50', 'z30', 'x-t', 'x-e', 'x-h', 'x-pro', 'x-a', 'd7500', 'd5600', 'd3500', 'k-3', 'k-70'],
                'camera-mft'           => ['micro four thirds', 'micro 4/3', 'mft', 'm4/3', 'lumix g', 'om-d', 'pen-f', 'gh', 'g9', 'om-1', 'om-5'],
                'camera-1inch'         => ['1-inch', '1 inch', '1" sensor', 'rx100', 'zv-1', 'g7x', 'g9x', 'lx15', 'zs'],
                'camera-medium-format' => ['medium format', 'gfx', 'x1d', 'hasselblad', 'phase one', '645', '6x6', '6x7', '44x33'],
            ],
            'lenses' => [
                'lens-wide'        => ['wide-angle', 'wide angle', 'ultra-wide', 'ultra wide', '8mm', '10mm', '11mm', '12mm', '14mm', '15mm', '16mm', '18mm', '20mm', '21mm', '24mm', '28mm'],
                'lens-standard'     => ['standard', 'normal', '35mm', '40mm', '50mm', '55mm', '58mm', 'nifty fifty', 'pancake'],
                'lens-telephoto'    => ['telephoto', '70-200', '70-300', '85mm', '100mm', '105mm', '135mm', '200mm', 'portrait'],
                'lens-super-tele'   => ['super-telephoto', 'super telephoto', '300mm', '400mm', '500mm', '600mm', '800mm', 'wildlife', 'bird'],
                'lens-all-in-one'   => ['all-in-one', 'superzoom', '18-200', '18-300', '24-200', '24-240', '28-200', '28-300', 'travel zoom'],
            ],
            'accessories' => [
                'accessory-studio'  => ['studio', 'backdrop', 'stand', 'softbox', 'umbrella', 'reflector', 'diffuser'],
                'accessory-lighting' => ['flash', 'speedlight', 'strobe', 'led', 'continuous light', 'ring light', 'panel'],
                'accessory-audio'   => ['microphone', 'mic', 'recorder', 'shotgun', 'lavalier', 'wireless', 'windscreen', 'deadcat', 'audio'],
                'accessory-cables'  => ['cable', 'hdmi', 'usb', 'remote', 'trigger', 'transmitter', 'receiver', 'tether'],
                'accessory-cleaning' => ['cleaning', 'cleaner', 'lens pen', 'blower', 'cloth', 'sensor clean', 'dust', 'wet clean'],
            ],
            default => [],
        };
    }
}
