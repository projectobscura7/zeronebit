<?php

namespace App\Services\Pages;

class WhyChooseManager extends SectionManager
{
    protected string $sectionType = 'why_choose';

    protected function getDefaults(): array
    {
        return [
            'dslr-cameras' => ['badge' => 'DSLR', 'title' => 'Why Choose DSLR?', 'subtitle' => 'Optical viewfinders and proven reliability', 'reason_cards' => ['Optical Viewfinder', 'Battery Life', 'Lens Ecosystem', 'Durability'], 'cta_text' => 'Browse DSLR Cameras', 'cta_url' => '/cameras/dslr'],
            'mirrorless-cameras' => ['badge' => 'Mirrorless', 'title' => 'Why Choose Mirrorless?', 'subtitle' => 'The future of photography is here', 'reason_cards' => ['Compact & Light', 'Fast Autofocus', 'Electronic Viewfinder', 'Video Excellence'], 'cta_text' => 'Browse Mirrorless', 'cta_url' => '/cameras/mirrorless'],
            'compact-cameras' => ['badge' => 'Compact', 'title' => 'Why Choose Compact?', 'subtitle' => 'Pocket-sized powerhouses', 'reason_cards' => ['Portability', 'All-in-One', 'Travel Ready', 'Beginner Friendly'], 'cta_text' => 'Browse Compact Cameras', 'cta_url' => '/cameras/compact'],
        ];
    }

    protected function buildPrompt(string $typeSlug): string
    {
        return "Create a 'Why Choose' landing page section for {$typeSlug} on a camera review site.\n"
            . "Return JSON with: badge, title, subtitle, reason_cards (array of 4 strings), cta_text, cta_url.";
    }
}
