<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TaxonomySeeder extends Seeder
{
    public function run(): void
    {
        $this->seedGroups();
        $this->seedTypes();
        $this->seedCategories();
        $this->seedTiers();
    }

    private function seedGroups(): void
    {
        $groups = [
            ['name' => 'Camera', 'slug' => 'camera', 'icon' => '📸', 'sort_order' => 1],
            ['name' => 'Lens', 'slug' => 'lens', 'icon' => '🔍', 'sort_order' => 2],
            ['name' => 'Accessory', 'slug' => 'accessory', 'icon' => '🔧', 'sort_order' => 3],
        ];

        foreach ($groups as $group) {
            DB::table('product_groups')->updateOrInsert(
                ['slug' => $group['slug']],
                $group + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    private function seedTypes(): void
    {
        $cameraGroupId = DB::table('product_groups')->where('slug', 'camera')->value('id');
        $lensGroupId = DB::table('product_groups')->where('slug', 'lens')->value('id');
        $accessoryGroupId = DB::table('product_groups')->where('slug', 'accessory')->value('id');

        $types = [
            // Camera types
            ['product_group_id' => $cameraGroupId, 'name' => 'DSLR Cameras', 'slug' => 'dslr-cameras', 'sort_order' => 1],
            ['product_group_id' => $cameraGroupId, 'name' => 'Mirrorless Cameras', 'slug' => 'mirrorless-cameras', 'sort_order' => 2],
            ['product_group_id' => $cameraGroupId, 'name' => 'Compact Cameras', 'slug' => 'compact-cameras', 'sort_order' => 3],
            ['product_group_id' => $cameraGroupId, 'name' => 'Aerial Cameras', 'slug' => 'aerial-cameras', 'sort_order' => 4],
            // Lens types
            ['product_group_id' => $lensGroupId, 'name' => 'Prime Lenses', 'slug' => 'prime-lenses', 'sort_order' => 1],
            ['product_group_id' => $lensGroupId, 'name' => 'Zoom Lenses', 'slug' => 'zoom-lenses', 'sort_order' => 2],
            ['product_group_id' => $lensGroupId, 'name' => 'Macro Lenses', 'slug' => 'macro-lenses', 'sort_order' => 3],
            ['product_group_id' => $lensGroupId, 'name' => 'Telephoto Lenses', 'slug' => 'telephoto-lenses', 'sort_order' => 4],
            ['product_group_id' => $lensGroupId, 'name' => 'Wide Angle Lenses', 'slug' => 'wide-angle-lenses', 'sort_order' => 5],
            ['product_group_id' => $lensGroupId, 'name' => 'Specialty Lenses', 'slug' => 'specialty-lenses', 'sort_order' => 6],
            // Accessory types
            ['product_group_id' => $accessoryGroupId, 'name' => 'Tripods', 'slug' => 'tripods', 'sort_order' => 1],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Gimbals', 'slug' => 'gimbals', 'sort_order' => 2],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Filters', 'slug' => 'filters', 'sort_order' => 3],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Bags', 'slug' => 'bags', 'sort_order' => 4],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Straps', 'slug' => 'straps', 'sort_order' => 5],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Memory Cards', 'slug' => 'memory-cards', 'sort_order' => 6],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Batteries & Chargers', 'slug' => 'batteries', 'sort_order' => 7],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Lighting', 'slug' => 'lighting', 'sort_order' => 8],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Audio', 'slug' => 'audio', 'sort_order' => 9],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Monitors', 'slug' => 'monitors', 'sort_order' => 10],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Remotes & Triggers', 'slug' => 'remotes', 'sort_order' => 11],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Cleaning Kits', 'slug' => 'cleaning', 'sort_order' => 12],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Cages & Rigs', 'slug' => 'cages-rigs', 'sort_order' => 13],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Underwater', 'slug' => 'underwater', 'sort_order' => 14],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Other', 'slug' => 'other', 'sort_order' => 99],
        ];

        foreach ($types as $type) {
            DB::table('product_types')->updateOrInsert(
                ['slug' => $type['slug']],
                $type + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    private function seedCategories(): void
    {
        $cameraGroupId = DB::table('product_groups')->where('slug', 'camera')->value('id');
        $lensGroupId = DB::table('product_groups')->where('slug', 'lens')->value('id');
        $accessoryGroupId = DB::table('product_groups')->where('slug', 'accessory')->value('id');

        $categories = [
            // Camera categories (use-case / sensor size)
            ['product_group_id' => $cameraGroupId, 'name' => 'Full-Frame Cameras', 'slug' => 'full-frame-cameras', 'sort_order' => 1],
            ['product_group_id' => $cameraGroupId, 'name' => 'APS-C Cameras', 'slug' => 'aps-c-cameras', 'sort_order' => 2],
            ['product_group_id' => $cameraGroupId, 'name' => 'Medium Format Cameras', 'slug' => 'medium-format-cameras', 'sort_order' => 3],
            ['product_group_id' => $cameraGroupId, 'name' => 'Vlogging Cameras', 'slug' => 'vlogging-cameras', 'sort_order' => 4],
            ['product_group_id' => $cameraGroupId, 'name' => 'Aerial Cameras', 'slug' => 'aerial-cameras', 'sort_order' => 5],
            ['product_group_id' => $cameraGroupId, 'name' => '360 Cameras', 'slug' => '360-cameras', 'sort_order' => 6],
            // Lens categories (focal range)
            ['product_group_id' => $lensGroupId, 'name' => 'Wide-Angle Lenses', 'slug' => 'wide-angle-lenses', 'sort_order' => 1],
            ['product_group_id' => $lensGroupId, 'name' => 'Standard Lenses', 'slug' => 'standard-lenses', 'sort_order' => 2],
            ['product_group_id' => $lensGroupId, 'name' => 'Telephoto Lenses', 'slug' => 'telephoto-lenses', 'sort_order' => 3],
            ['product_group_id' => $lensGroupId, 'name' => 'Super Telephoto Lenses', 'slug' => 'super-telephoto-lenses', 'sort_order' => 4],
            ['product_group_id' => $lensGroupId, 'name' => 'Macro Lenses', 'slug' => 'macro-lenses', 'sort_order' => 5],
            // Accessory categories (use-case)
            ['product_group_id' => $accessoryGroupId, 'name' => 'Tripods & Monopods', 'slug' => 'tripods', 'sort_order' => 1],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Gimbals', 'slug' => 'gimbals', 'sort_order' => 2],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Bags & Cases', 'slug' => 'bags', 'sort_order' => 3],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Filters', 'slug' => 'filters', 'sort_order' => 4],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Lighting & Flash', 'slug' => 'lighting', 'sort_order' => 5],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Audio Gear', 'slug' => 'audio', 'sort_order' => 6],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Batteries & Chargers', 'slug' => 'batteries', 'sort_order' => 7],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Memory Cards', 'slug' => 'memory', 'sort_order' => 8],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Cables & Adapters', 'slug' => 'cables', 'sort_order' => 9],
        ];

        foreach ($categories as $cat) {
            DB::table('product_categories')->updateOrInsert(
                ['slug' => $cat['slug']],
                $cat + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    private function seedTiers(): void
    {
        $cameraGroupId = DB::table('product_groups')->where('slug', 'camera')->value('id');
        $lensGroupId = DB::table('product_groups')->where('slug', 'lens')->value('id');
        $accessoryGroupId = DB::table('product_groups')->where('slug', 'accessory')->value('id');

        $tiers = [
            // Camera tiers (price band)
            ['product_group_id' => $cameraGroupId, 'name' => 'Budget Cameras', 'slug' => 'budget-cameras', 'sort_order' => 1],
            ['product_group_id' => $cameraGroupId, 'name' => 'Mid-Range Cameras', 'slug' => 'mid-range-cameras', 'sort_order' => 2],
            ['product_group_id' => $cameraGroupId, 'name' => 'Premium Cameras', 'slug' => 'premium-cameras', 'sort_order' => 3],
            // Lens tiers
            ['product_group_id' => $lensGroupId, 'name' => 'Budget Lenses', 'slug' => 'budget-lenses', 'sort_order' => 1],
            ['product_group_id' => $lensGroupId, 'name' => 'Mid-Range Lenses', 'slug' => 'mid-range-lenses', 'sort_order' => 2],
            ['product_group_id' => $lensGroupId, 'name' => 'Premium Lenses', 'slug' => 'premium-lenses', 'sort_order' => 3],
            // Accessory tiers
            ['product_group_id' => $accessoryGroupId, 'name' => 'Budget Accessories', 'slug' => 'budget-accessories', 'sort_order' => 1],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Mid-Range Accessories', 'slug' => 'mid-range-accessories', 'sort_order' => 2],
            ['product_group_id' => $accessoryGroupId, 'name' => 'Premium Accessories', 'slug' => 'premium-accessories', 'sort_order' => 3],
        ];

        foreach ($tiers as $tier) {
            DB::table('product_tiers')->updateOrInsert(
                ['slug' => $tier['slug']],
                $tier + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
