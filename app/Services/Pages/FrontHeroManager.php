<?php

namespace App\Services\Pages;

class FrontHeroManager extends SectionManager
{
    protected string $sectionType = 'front_hero';

    protected function getDefaults(): array
    {
        return [
            'default' => ['hero_title' => 'Your Ultimate Camera Guide', 'hero_subtitle' => 'Expert reviews, in-depth comparisons, and buying advice for every photographer', 'hero_cta_text' => 'Start Exploring', 'hero_cta_url' => '/cameras', 'hero_badge' => '2026 Edition'],
        ];
    }

    protected function buildPrompt(string $typeSlug): string
    {
        return "Create a homepage hero section for a camera review website.\n"
            . "Return JSON with: hero_title, hero_subtitle, hero_cta_text, hero_cta_url, hero_badge.";
    }
}
