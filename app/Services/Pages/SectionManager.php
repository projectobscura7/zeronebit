<?php

namespace App\Services\Pages;

use App\Services\Ai\AiManager;
use Illuminate\Support\Facades\DB;

/**
 * Abstract base for AI-generated page section managers.
 * Consolidates the pattern shared across 8 CP Agent section classes.
 */
abstract class SectionManager
{
    protected string $sectionType;

    public function __construct(protected AiManager $ai) {}

    /**
     * Get all sections of this type.
     */
    public function getAll(): array
    {
        return DB::table('page_sections')
            ->where('section_type', $this->sectionType)
            ->get()
            ->keyBy('type_slug')
            ->toArray();
    }

    /**
     * Get a specific section by type slug.
     */
    public function get(string $typeSlug): ?array
    {
        $row = DB::table('page_sections')
            ->where('section_type', $this->sectionType)
            ->where('type_slug', $typeSlug)
            ->first();

        if (!$row) return null;

        return json_decode($row->data, true);
    }

    /**
     * Save section data.
     */
    public function save(string $typeSlug, array $data): void
    {
        DB::table('page_sections')->updateOrInsert(
            ['section_type' => $this->sectionType, 'type_slug' => $typeSlug],
            [
                'data' => json_encode($data),
                'updated_at' => now(),
                'created_at' => DB::raw('COALESCE(created_at, NOW())'),
            ]
        );
    }

    /**
     * Reset a section to its defaults.
     */
    public function reset(string $typeSlug): void
    {
        $defaults = $this->getDefaults()[$typeSlug] ?? null;
        if ($defaults) {
            $this->save($typeSlug, $defaults);
        } else {
            DB::table('page_sections')
                ->where('section_type', $this->sectionType)
                ->where('type_slug', $typeSlug)
                ->delete();
        }
    }

    /**
     * Generate section content via AI.
     */
    public function generate(string $typeSlug): array
    {
        $prompt = $this->buildPrompt($typeSlug);

        $result = $this->ai->client()->generateJson(
            'You are an expert content writer for a camera review website. Output valid JSON only.',
            $prompt
        );

        if (!empty($result)) {
            $this->save($typeSlug, $result);
        }

        return $result;
    }

    /**
     * Get registered types for this section.
     */
    public function getRegisteredTypes(): array
    {
        return DB::table('page_section_registries')
            ->where('section_type', $this->sectionType)
            ->pluck('label', 'type_slug')
            ->toArray();
    }

    /**
     * Register a type for page display.
     */
    public function registerPage(string $typeSlug, string $label): void
    {
        DB::table('page_section_registries')->updateOrInsert(
            ['section_type' => $this->sectionType, 'type_slug' => $typeSlug],
            ['label' => $label, 'updated_at' => now(), 'created_at' => DB::raw('COALESCE(created_at, NOW())')]
        );
    }

    /**
     * Unregister a type.
     */
    public function unregisterPage(string $typeSlug): void
    {
        DB::table('page_section_registries')
            ->where('section_type', $this->sectionType)
            ->where('type_slug', $typeSlug)
            ->delete();
    }

    /**
     * Get default content for each type slug.
     */
    abstract protected function getDefaults(): array;

    /**
     * Build the AI prompt for generating this section.
     */
    abstract protected function buildPrompt(string $typeSlug): string;
}
