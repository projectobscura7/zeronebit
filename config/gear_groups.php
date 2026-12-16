<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Homepage gear groups
    |--------------------------------------------------------------------------
    |
    | Every ProductGroup row is rendered automatically on the homepage. The
    | entries below only customise presentation; a missing group falls back
    | to sensible defaults derived from the database row.
    |
    | New group checklist:
    |   1. Add the ProductGroup row + types/categories/tiers in admin.
    |   2. Optionally add an entry here (accent, copy, art, archive URL).
    |   3. Optionally drop a sprite: resources/views/home-sections/partials/
    |      gear-sprite-{art_group}.blade.php
    |   4. Optionally drop CSS: public/css/home-groups/{slug}.css
    |   5. Optionally drop JS: resources/js/home/groups/{slug}.js
    |
    */
    'groups' => [
        'cameras' => [
            'section_id' => 'camera-categories-main',
            'kicker' => 'Camera Finder',
            'title_lead' => 'Find Your Perfect ',
            'title_accent' => 'Camera',
            'subtitle' => 'DSLR, mirrorless, or compact — pick your type, browse categories, or jump to your budget.',
            'cta_text' => 'Open the full camera archive with all filters.',
            'cta_label' => 'Browse All Cameras',
            'accent' => '#00ff9d',
            'accent_alt' => '#22d3ee',
            'art_group' => 'camera',
            'art_side' => 'left',
            'icon' => 'fa-camera',
        ],

        'lenses' => [
            'section_id' => 'lens-categories',
            'kicker' => 'Lens Finder',
            'title_lead' => 'Find Your Perfect ',
            'title_accent' => 'Lens',
            'subtitle' => 'Prime, zoom, or macro — pick your type, browse categories, or jump to your budget.',
            'cta_text' => 'Open the full lens archive with all filters.',
            'cta_label' => 'Browse All Lenses',
            'accent' => '#3b82f6',
            'accent_alt' => '#a78bfa',
            'art_group' => 'lens',
            'art_side' => 'right',
            'icon' => 'fa-eye',
        ],

        'accessories' => [
            'section_id' => 'accessories-categories-main',
            'kicker' => 'Accessory Finder',
            'title_lead' => 'Gear Up With the Right ',
            'title_accent' => 'Accessories',
            'subtitle' => 'Tripods, lighting, filters and more — pick your type, browse categories, or jump to your budget.',
            'cta_text' => 'Open the full accessories archive with all filters.',
            'cta_label' => 'Browse All Accessories',
            'accent' => '#f59e0b',
            'accent_alt' => '#facc15',
            'art_group' => 'accessory',
            'art_side' => 'left',
            'icon' => 'fa-box-open',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fallback accent palette
    |--------------------------------------------------------------------------
    |
    | Used for new groups that do not define an accent. The pair is chosen
    | deterministically from the group slug, so a group always keeps its
    | colours without needing a database column.
    |
    */
    'palette' => [
        ['#00ff9d', '#22d3ee'],
        ['#3b82f6', '#a78bfa'],
        ['#f59e0b', '#facc15'],
        ['#ec4899', '#a78bfa'],
        ['#10b981', '#22d3ee'],
        ['#ef4444', '#f59e0b'],
        ['#06b6d4', '#3b82f6'],
        ['#8b5cf6', '#ec4899'],
        ['#14b8a6', '#00ff9d'],
        ['#eab308', '#f97316'],
    ],
];
