<?php

namespace App\Services\Pages;

class LensHeroManager extends SectionManager
{
    protected string $sectionType = 'lens_hero';

    protected function getDefaults(): array
    {
        return [
            'prime-lenses' => ['hero_badge' => 'Prime Lenses', 'hero_title' => 'Crystal Clear Prime Lenses', 'hero_subtitle' => 'Experience superior sharpness and beautiful bokeh', 'hero_cta' => 'Explore Prime Lenses', 'hero_image' => '/images/prime-lenses.jpg'],
            'zoom-lenses' => ['hero_badge' => 'Zoom Lenses', 'hero_title' => 'Versatile Zoom Lenses', 'hero_subtitle' => 'One lens, endless possibilities', 'hero_cta' => 'Explore Zoom Lenses', 'hero_image' => '/images/zoom-lenses.jpg'],
        ];
    }

    protected function buildPrompt(string $typeSlug): string
    {
        return "Create a hero section for {$typeSlug} on a camera review site.\n"
            . "Return JSON with: hero_badge, hero_title, hero_subtitle, hero_cta, hero_image (placeholder path).";
    }
}
