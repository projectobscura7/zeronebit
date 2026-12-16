<?php

namespace App\Services\Pages;

class LensTiersManager extends SectionManager
{
    protected string $sectionType = 'lens_tiers';

    protected function getDefaults(): array
    {
        return [
            'prime-lenses' => ['badge' => 'Prime', 'title' => 'Prime Lenses', 'subtitle' => 'Maximum sharpness, wide apertures', 'feature_cards' => ['f/1.2-f/1.8 Apertures', 'Superior Sharpness', 'Compact Build'], 'cta' => 'Browse Prime Lenses'],
            'zoom-lenses' => ['badge' => 'Zoom', 'title' => 'Zoom Lenses', 'subtitle' => 'Versatility in every focal length', 'feature_cards' => ['Wide Range', 'Image Stabilization', 'All-in-One Travel'], 'cta' => 'Browse Zoom Lenses'],
            'wide-angle-lenses' => ['badge' => 'Wide', 'title' => 'Wide Angle Lenses', 'subtitle' => 'Capture more of the scene', 'feature_cards' => ['Landscape Mastery', 'Architecture', 'Astrophotography'], 'cta' => 'Browse Wide Lenses'],
            'telephoto-lenses' => ['badge' => 'Tele', 'title' => 'Telephoto Lenses', 'subtitle' => 'Reach farther, capture closer', 'feature_cards' => ['Wildlife & Sports', 'Background Compression', 'Professional Results'], 'cta' => 'Browse Telephoto Lenses'],
            'macro-lenses' => ['badge' => 'Macro', 'title' => 'Macro Lenses', 'subtitle' => 'The tiny world, magnified', 'feature_cards' => ['1:1 Magnification', 'Incredible Detail', 'Close Focusing'], 'cta' => 'Browse Macro Lenses'],
        ];
    }

    protected function buildPrompt(string $typeSlug): string
    {
        return "Create a lens tier section for {$typeSlug} on a camera review site.\n"
            . "Return JSON with: badge, title, subtitle, feature_cards (array of 3 strings), cta.";
    }
}
