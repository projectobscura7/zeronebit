<?php

namespace App\Services\Pages;

class CameraSectionsManager extends SectionManager
{
    protected string $sectionType = 'camera_sections';

    protected function getDefaults(): array
    {
        return [
            'mirrorless-cameras' => ['badge' => 'Mirrorless', 'title' => 'Mirrorless Cameras', 'subtitle' => 'The best in modern photography', 'stats' => ['4K+ Video', 'Fast AF', 'Compact'], 'tags' => ['Sony', 'Canon', 'Nikon', 'Fujifilm']],
            'dslr-cameras' => ['badge' => 'DSLR', 'title' => 'DSLR Cameras', 'subtitle' => 'Battle-tested reliability', 'stats' => ['OVF', 'Long Battery', 'Huge Lens Lineup'], 'tags' => ['Canon', 'Nikon', 'Pentax']],
            'compact-cameras' => ['badge' => 'Compact', 'title' => 'Compact Cameras', 'subtitle' => 'Point, shoot, create', 'stats' => ['Pocket Size', 'All-in-One', 'Beginner Friendly'], 'tags' => ['Sony', 'Canon', 'Ricoh', 'Panasonic']],
        ];
    }

    protected function buildPrompt(string $typeSlug): string
    {
        return "Create a camera category section for {$typeSlug} for a camera review site.\n"
            . "Return JSON with: badge, title, subtitle, stats (array of 3-4 feature highlights), tags (array of 4 brand names).";
    }
}
