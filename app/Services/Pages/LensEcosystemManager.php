<?php

namespace App\Services\Pages;

class LensEcosystemManager extends SectionManager
{
    protected string $sectionType = 'lens_ecosystem';

    protected function getDefaults(): array
    {
        return [
            'prime-lenses' => ['page_title' => 'Prime Lens Ecosystem', 'hero' => 'Discover the perfect prime lens for your system', 'ecosystem_zones' => ['Wide Prime (14-35mm)', 'Standard Prime (40-58mm)', 'Portrait Prime (85-135mm)', 'Super Telephoto Prime (200mm+)'], 'cta' => 'Find Your Prime Lens'],
            'zoom-lenses' => ['page_title' => 'Zoom Lens Ecosystem', 'hero' => 'Versatility across every focal range', 'ecosystem_zones' => ['Standard Zoom (24-70mm)', 'Telephoto Zoom (70-200mm)', 'Super Telephoto Zoom (150-600mm)', 'All-in-One Zoom (18-300mm)'], 'cta' => 'Find Your Zoom Lens'],
        ];
    }

    protected function buildPrompt(string $typeSlug): string
    {
        return "Create a lens ecosystem page section for {$typeSlug} on a camera review site.\n"
            . "Return JSON with: page_title, hero, ecosystem_zones (array of 4 strings), cta.";
    }
}
