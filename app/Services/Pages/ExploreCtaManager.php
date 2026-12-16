<?php

namespace App\Services\Pages;

class ExploreCtaManager extends SectionManager
{
    protected string $sectionType = 'explore_cta';

    protected function getDefaults(): array
    {
        return [
            'mirrorless-cameras' => ['section_title' => 'Explore Mirrorless', 'section_subtitle' => 'Find your perfect match', 'cards' => ['Sony Alpha Series', 'Canon EOS R System', 'Nikon Z Mount'], 'cta_label' => 'View All Mirrorless', 'cta_url' => '/cameras/mirrorless'],
            'dslr-cameras' => ['section_title' => 'Explore DSLRs', 'section_subtitle' => 'Proven optical excellence', 'cards' => ['Canon EOS DSLRs', 'Nikon F-Mount', 'Pentax K System'], 'cta_label' => 'View All DSLRs', 'cta_url' => '/cameras/dslr'],
            'compact-cameras' => ['section_title' => 'Explore Compact', 'section_subtitle' => 'Small camera, big results', 'cards' => ['Sony RX Series', 'Ricoh GR', 'Canon PowerShot'], 'cta_label' => 'View All Compact', 'cta_url' => '/cameras/compact'],
        ];
    }

    protected function buildPrompt(string $typeSlug): string
    {
        return "Create an Explore CTA section for {$typeSlug} on a camera review site.\n"
            . "Return JSON with: section_title, section_subtitle, cards (array of 3 product lines), cta_label, cta_url.";
    }
}
