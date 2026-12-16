<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use App\Models\ProductGroup;
use App\Models\ProductTier;
use App\Models\ProductType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductTaxonomySeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        ProductTier::query()->delete();
        ProductCategory::query()->delete();
        ProductType::query()->delete();
        ProductGroup::query()->delete();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $data = $this->taxonomyData();

        foreach ($data as $g) {
            $group = ProductGroup::create([
                'name' => $g['name'], 'slug' => $g['slug'],
                'icon' => $g['icon'], 'description' => $g['desc'], 'sort_order' => $g['order'],
            ]);
            foreach ($g['types'] as $t) {
                ProductType::create([...$t, 'product_group_id' => $group->id]);
            }
            foreach ($g['categories'] as $c) {
                ProductCategory::create([...$c, 'product_group_id' => $group->id]);
            }
            foreach ($g['tiers'] as $t) {
                ProductTier::create([...$t, 'product_group_id' => $group->id]);
            }
        }

        $this->command->info('Seeded: ' . ProductGroup::count() . ' groups, ' .
            ProductType::count() . ' types, ' . ProductCategory::count() . ' cats, ' . ProductTier::count() . ' tiers');
    }

    private function taxonomyData(): array
    {
        return [
            [
                'name' => 'Cameras', 'slug' => 'cameras', 'icon' => '📸',
                'desc' => 'DSLR, mirrorless, compact, action, and 360 cameras', 'order' => 1,
                'types' => [
                    ['name' => 'DSLR', 'slug' => 'camera-dslr', 'icon' => '📷', 'description' => 'Optical viewfinder, robust build, vast lens ecosystems', 'sort_order' => 1],
                    ['name' => 'Mirrorless', 'slug' => 'camera-mirrorless', 'icon' => '⚡', 'description' => 'Electronic viewfinder, compact body, cutting-edge AF', 'sort_order' => 2],
                    ['name' => 'Compact', 'slug' => 'camera-compact', 'icon' => '📱', 'description' => 'Fixed lens, pocketable, point-and-shoot', 'sort_order' => 3],
                    ['name' => 'Action', 'slug' => 'camera-action', 'icon' => '🏄', 'description' => 'Rugged, waterproof, for extreme sports', 'sort_order' => 4],
                    ['name' => '360°', 'slug' => 'camera-360', 'icon' => '🌐', 'description' => 'Dual-lens spherical capture for VR', 'sort_order' => 5],
                ],
                'categories' => [
                    ['name' => 'Full-Frame', 'slug' => 'camera-full-frame', 'icon' => '🖼️', 'description' => '35mm sensor — maximum detail and low-light performance', 'sort_order' => 1],
                    ['name' => 'APS-C', 'slug' => 'camera-aps-c', 'icon' => '🔲', 'description' => 'Crop sensor — great balance of quality and size', 'sort_order' => 2],
                    ['name' => 'Micro Four Thirds', 'slug' => 'camera-mft', 'icon' => '📐', 'description' => 'Compact sensor with extensive lens options', 'sort_order' => 3],
                    ['name' => '1-inch Sensor', 'slug' => 'camera-1inch', 'icon' => '📏', 'description' => 'Premium compact sensor — superior to smartphone', 'sort_order' => 4],
                    ['name' => 'Medium Format', 'slug' => 'camera-medium-format', 'icon' => '🏆', 'description' => 'Larger than full-frame — ultimate resolution', 'sort_order' => 5],
                ],
                'tiers' => [
                    ['name' => 'Entry-Level', 'slug' => 'camera-entry', 'icon' => '🥉', 'description' => 'Budget-friendly, beginner-focused', 'sort_order' => 1],
                    ['name' => 'Mid-Range', 'slug' => 'camera-mid', 'icon' => '🥈', 'description' => 'Enthusiast-grade with advanced features', 'sort_order' => 2],
                    ['name' => 'Premium', 'slug' => 'camera-premium', 'icon' => '🥇', 'description' => 'Semi-pro build, weather sealing, pro features', 'sort_order' => 3],
                    ['name' => 'Professional', 'slug' => 'camera-pro', 'icon' => '👑', 'description' => 'Flagship performance, no compromises', 'sort_order' => 4],
                ],
            ],
            [
                'name' => 'Lenses', 'slug' => 'lenses', 'icon' => '🔍',
                'desc' => 'Prime, zoom, macro, tilt-shift, and fisheye lenses', 'order' => 2,
                'types' => [
                    ['name' => 'Prime', 'slug' => 'lens-prime', 'icon' => '🔘', 'description' => 'Fixed focal length — superior sharpness', 'sort_order' => 1],
                    ['name' => 'Zoom', 'slug' => 'lens-zoom', 'icon' => '🔎', 'description' => 'Variable focal length — flexibility without lens changes', 'sort_order' => 2],
                    ['name' => 'Macro', 'slug' => 'lens-macro', 'icon' => '🔬', 'description' => '1:1 magnification for extreme close-ups', 'sort_order' => 3],
                    ['name' => 'Tilt-Shift', 'slug' => 'lens-tilt-shift', 'icon' => '📐', 'description' => 'Perspective control for architecture', 'sort_order' => 4],
                    ['name' => 'Fisheye', 'slug' => 'lens-fisheye', 'icon' => '🐟', 'description' => '180°+ field of view, characteristic distortion', 'sort_order' => 5],
                ],
                'categories' => [
                    ['name' => 'Wide-Angle', 'slug' => 'lens-wide', 'icon' => '🌄', 'description' => 'Under 35mm — landscapes, architecture', 'sort_order' => 1],
                    ['name' => 'Standard', 'slug' => 'lens-standard', 'icon' => '👁️', 'description' => '35-70mm — natural perspective, street, portrait', 'sort_order' => 2],
                    ['name' => 'Telephoto', 'slug' => 'lens-telephoto', 'icon' => '🔭', 'description' => '70-300mm — sports, wildlife', 'sort_order' => 3],
                    ['name' => 'Super-Telephoto', 'slug' => 'lens-super-tele', 'icon' => '🛰️', 'description' => '300mm+ — birds, astrophotography', 'sort_order' => 4],
                    ['name' => 'All-in-One', 'slug' => 'lens-all-in-one', 'icon' => '🎒', 'description' => 'Superzoom covering wide to telephoto', 'sort_order' => 5],
                ],
                'tiers' => [
                    ['name' => 'Budget', 'slug' => 'lens-budget', 'icon' => '🥉', 'description' => 'Affordable, great optical value', 'sort_order' => 1],
                    ['name' => 'Mid-Range', 'slug' => 'lens-mid', 'icon' => '🥈', 'description' => 'Better build, weather sealing', 'sort_order' => 2],
                    ['name' => 'Premium', 'slug' => 'lens-premium', 'icon' => '🥇', 'description' => 'Pro-grade optics, metal construction', 'sort_order' => 3],
                    ['name' => 'Professional', 'slug' => 'lens-pro', 'icon' => '👑', 'description' => 'Flagship glass, cinema-grade', 'sort_order' => 4],
                ],
            ],
            [
                'name' => 'Accessories', 'slug' => 'accessories', 'icon' => '🔧',
                'desc' => 'Tripods, filters, bags, memory cards, batteries, and more', 'order' => 3,
                'types' => [
                    ['name' => 'Tripods', 'slug' => 'accessory-tripods', 'icon' => '📐', 'description' => 'Stabilization for long exposures and video', 'sort_order' => 1],
                    ['name' => 'Filters', 'slug' => 'accessory-filters', 'icon' => '🎨', 'description' => 'UV, ND, CPL — protect and enhance in-camera', 'sort_order' => 2],
                    ['name' => 'Bags & Cases', 'slug' => 'accessory-bags', 'icon' => '🎒', 'description' => 'Carry and protect your gear', 'sort_order' => 3],
                    ['name' => 'Memory Cards', 'slug' => 'accessory-cards', 'icon' => '💾', 'description' => 'SD, CFexpress, microSD — fast storage', 'sort_order' => 4],
                    ['name' => 'Batteries & Power', 'slug' => 'accessory-batteries', 'icon' => '🔋', 'description' => 'Spare batteries, grips, chargers', 'sort_order' => 5],
                ],
                'categories' => [
                    ['name' => 'Studio', 'slug' => 'accessory-studio', 'icon' => '🏠', 'description' => 'Indoor and controlled-environment gear', 'sort_order' => 1],
                    ['name' => 'Lighting', 'slug' => 'accessory-lighting', 'icon' => '💡', 'description' => 'Flashes, LEDs, reflectors, softboxes', 'sort_order' => 2],
                    ['name' => 'Audio', 'slug' => 'accessory-audio', 'icon' => '🎙️', 'description' => 'Microphones, recorders, wind protection', 'sort_order' => 3],
                    ['name' => 'Cables & Connectivity', 'slug' => 'accessory-cables', 'icon' => '🔌', 'description' => 'HDMI, USB, remote triggers', 'sort_order' => 4],
                    ['name' => 'Cleaning & Care', 'slug' => 'accessory-cleaning', 'icon' => '🧹', 'description' => 'Sensor cleaners, lens cloths, weather protection', 'sort_order' => 5],
                ],
                'tiers' => [
                    ['name' => 'Budget', 'slug' => 'accessory-budget', 'icon' => '🥉', 'description' => 'Basic functionality, great for beginners', 'sort_order' => 1],
                    ['name' => 'Mid-Range', 'slug' => 'accessory-mid', 'icon' => '🥈', 'description' => 'Better materials for enthusiasts', 'sort_order' => 2],
                    ['name' => 'Premium', 'slug' => 'accessory-premium', 'icon' => '🥇', 'description' => 'Professional-grade materials', 'sort_order' => 3],
                ],
            ],
        ];
    }
}
