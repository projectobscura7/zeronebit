<?php

namespace App\Support;

use App\Models\ProductGroup;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class GearGroups
{
    /** @var array<string, bool> */
    private static array $spriteCache = [];

    /**
     * Resolve the presentation data for a group. Unknown groups receive
     * deterministic defaults so a new database row renders without code.
     */
    public static function presentation(ProductGroup $group, int $index = 0): array
    {
        $config = config("gear_groups.groups.{$group->slug}", []);
        [$fallbackAccent, $fallbackAccentAlt] = self::paletteFor($group->slug);

        return [
            'slug' => $group->slug,
            'groupName' => $group->name,
            'description' => $group->description,
            'artGroup' => self::resolveArtGroup($group, $config),
            'sectionId' => $config['section_id'] ?? (Str::slug($group->name) . '-categories'),
            'kicker' => $config['kicker'] ?? ($group->name . ' Finder'),
            'titleLead' => $config['title_lead'] ?? 'Find Your Perfect ',
            'titleAccent' => $config['title_accent'] ?? Str::singular($group->name),
            'subtitle' => $config['subtitle'] ?? ($group->description ?: 'Browse every ' . strtolower(Str::singular($group->name)) . ' type, category, and budget tier.'),
            'ctaText' => $config['cta_text'] ?? ('Open the full ' . strtolower($group->name) . ' archive with all filters.'),
            'ctaLabel' => $config['cta_label'] ?? ('Browse All ' . $group->name),
            'accent' => $config['accent'] ?? $fallbackAccent,
            'accentAlt' => $config['accent_alt'] ?? $fallbackAccentAlt,
            'artSide' => $config['art_side'] ?? ($index % 2 === 0 ? 'left' : 'right'),
            'icon' => $config['icon'] ?? 'fa-cube',
        ];
    }

    /**
     * Pick an art family for a product type. Known groups map through config;
     * unknown types fall back to the generic sprite.
     */
    public static function artGroupForType(?string $type): string
    {
        if (! $type) {
            return 'generic';
        }

        $config = config('gear_groups.groups.' . Str::plural($type), []);

        if (! empty($config['art_group'])) {
            return $config['art_group'];
        }

        if (in_array($type, ['camera', 'lens', 'accessory', 'generic'], true)) {
            return $type;
        }

        $plural = Str::plural($type);
        $spriteView = "home-sections.partials.gear-sprite-{$plural}";

        self::$spriteCache[$spriteView] ??= View::exists($spriteView);

        return self::$spriteCache[$spriteView] ? $plural : 'generic';
    }

    /**
     * Pick a display colour for a product type without touching the database.
     */
    public static function accentForType(?string $type): string
    {
        if (! $type) {
            return '#00ff9d';
        }

        $config = config('gear_groups.groups.' . Str::plural($type), []);

        if (! empty($config['accent'])) {
            return $config['accent'];
        }

        return self::paletteFor($type)[0];
    }

    public static function typeLabel(?string $type): string
    {
        return $type ? Str::headline($type) : 'Gear';
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function paletteFor(string $key): array
    {
        $palette = config('gear_groups.palette', [['#00ff9d', '#22d3ee']]);
        $index = crc32($key) % count($palette);

        return $palette[$index];
    }

    private static function resolveArtGroup(ProductGroup $group, array $config): string
    {
        if (! empty($config['art_group'])) {
            return $config['art_group'];
        }

        if (View::exists("home-sections.partials.gear-sprite-{$group->slug}")) {
            return $group->slug;
        }

        return 'generic';
    }
}
