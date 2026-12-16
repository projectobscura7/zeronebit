<?php

namespace App\Services\Pages;

class CameraAccessoriesManager extends SectionManager
{
    protected string $sectionType = 'camera_accessories';

    protected function getDefaults(): array
    {
        return [
            'tripods' => ['header' => 'Tripods & Monopods', 'intro' => 'Stable support for every shot', 'product_grid' => ['Travel Tripods', 'Professional Tripods', 'Monopods', 'Mini Tripods'], 'footer_cta' => 'Browse Tripods'],
            'bags' => ['header' => 'Bags & Cases', 'intro' => 'Protect your gear in style', 'product_grid' => ['Backpacks', 'Shoulder Bags', 'Sling Bags', 'Hard Cases'], 'footer_cta' => 'Browse Bags'],
            'filters' => ['header' => 'Filters', 'intro' => 'Transform your images in-camera', 'product_grid' => ['UV Filters', 'ND Filters', 'Polarizers', 'Graduated ND'], 'footer_cta' => 'Browse Filters'],
            'lighting' => ['header' => 'Lighting & Flash', 'intro' => 'Light your scene perfectly', 'product_grid' => ['Speedlites', 'LED Panels', 'Studio Strobes', 'Ring Lights'], 'footer_cta' => 'Browse Lighting'],
            'audio' => ['header' => 'Audio Gear', 'intro' => 'Capture crystal-clear sound', 'product_grid' => ['Shotgun Mics', 'Lavalier Mics', 'Recorders', 'Wireless Systems'], 'footer_cta' => 'Browse Audio'],
            'batteries' => ['header' => 'Batteries & Chargers', 'intro' => 'Never run out of power', 'product_grid' => ['Camera Batteries', 'External Chargers', 'Power Banks', 'Battery Grips'], 'footer_cta' => 'Browse Power'],
        ];
    }

    protected function buildPrompt(string $typeSlug): string
    {
        return "Create a camera accessories section for {$typeSlug} on a camera review site.\n"
            . "Return JSON with: header, intro, product_grid (array of 4 subcategory names), footer_cta.";
    }
}
