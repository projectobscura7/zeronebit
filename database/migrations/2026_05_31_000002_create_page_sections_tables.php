<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->string('section_type'); // why_choose, camera_sections, explore_cta, lens_tiers, lens_ecosystem, lens_hero, front_hero, camera_accessories
            $table->string('type_slug');    // e.g., dslr-cameras, zoom-lenses, tripods
            $table->json('data');
            $table->timestamps();
            $table->unique(['section_type', 'type_slug']);
        });

        Schema::create('page_section_registries', function (Blueprint $table) {
            $table->id();
            $table->string('section_type');
            $table->string('type_slug');
            $table->string('label');
            $table->timestamps();
            $table->unique(['section_type', 'type_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_section_registries');
        Schema::dropIfExists('page_sections');
    }
};
