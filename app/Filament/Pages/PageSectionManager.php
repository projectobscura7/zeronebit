<?php

namespace App\Filament\Pages;

use App\Models\ProductGroup;
use App\Models\ProductType;
use App\Services\Pages\SectionManager;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class PageSectionManager extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Page Sections';
    protected static ?int $navigationSort = 1;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Page Sections';
    protected static string $view = 'filament.pages.page-section-manager';

    public string $activeTab = 'why_choose';
    public string $selectedTypeSlug = '';
    public ?array $currentData = null;
    public ?array $registeredTypes = [];
    public bool $loading = false;

    /** Section form fields — editing currentData directly */
    public array $formFields = [];

    protected function getTabs(): array
    {
        return [
            'why_choose' => 'Why Choose',
            'camera_sections' => 'Camera Sections',
            'explore_cta' => 'Explore CTA',
            'lens_tiers' => 'Lens Tiers',
            'lens_ecosystem' => 'Lens Ecosystem',
            'lens_hero' => 'Lens Hero',
            'front_hero' => 'Front Hero',
            'camera_accessories' => 'Camera Accessories',
        ];
    }

    /** Get type options dynamically from ProductType DB records. */
    protected function getTypeOptions(string $sectionType): array
    {
        $groupId = match ($sectionType) {
            'why_choose', 'camera_sections', 'explore_cta', 'front_hero' => ProductGroup::where('slug', 'camera')->value('id'),
            'lens_tiers', 'lens_ecosystem', 'lens_hero' => ProductGroup::where('slug', 'lens')->value('id'),
            'camera_accessories' => ProductGroup::where('slug', 'accessory')->value('id'),
            default => null,
        };

        if (!$groupId) return [];

        return ProductType::where('product_group_id', $groupId)
            ->orderBy('sort_order')
            ->pluck('name', 'slug')
            ->toArray();
    }

    /** Get the section manager instance for the active tab. */
    protected function getSectionManager(): ?SectionManager
    {
        $class = match ($this->activeTab) {
            'why_choose' => \App\Services\Pages\WhyChooseManager::class,
            'camera_sections' => \App\Services\Pages\CameraSectionsManager::class,
            'explore_cta' => \App\Services\Pages\ExploreCtaManager::class,
            'lens_tiers' => \App\Services\Pages\LensTiersManager::class,
            'lens_ecosystem' => \App\Services\Pages\LensEcosystemManager::class,
            'lens_hero' => \App\Services\Pages\LensHeroManager::class,
            'front_hero' => \App\Services\Pages\FrontHeroManager::class,
            'camera_accessories' => \App\Services\Pages\CameraAccessoriesManager::class,
            default => null,
        };

        return $class ? app($class) : null;
    }

    public function mount(): void
    {
        $this->loadData();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->selectedTypeSlug = '';
        $this->currentData = null;
        $this->formFields = [];
        $this->loadRegisteredTypes();
    }

    public function updatedSelectedTypeSlug(): void
    {
        if ($this->selectedTypeSlug) {
            $this->loadSection();
        }
    }

    public function loadData(): void
    {
        $this->loadRegisteredTypes();
        if ($this->selectedTypeSlug) {
            $this->loadSection();
        }
    }

    public function loadRegisteredTypes(): void
    {
        $manager = $this->getSectionManager();
        if ($manager) {
            $this->registeredTypes = $manager->getRegisteredTypes();
        }
    }

    public function loadSection(): void
    {
        $manager = $this->getSectionManager();
        if ($manager && $this->selectedTypeSlug) {
            $this->currentData = $manager->get($this->selectedTypeSlug);
            $this->formFields = $this->currentData ?? [];
        }
    }

    public function generate(): void
    {
        if (!$this->selectedTypeSlug) return;

        $this->loading = true;
        try {
            $manager = $this->getSectionManager();
            if ($manager) {
                $this->currentData = $manager->generate($this->selectedTypeSlug);
                $this->formFields = $this->currentData ?? [];
                Notification::make()->title('Section generated!')->success()->send();
            }
        } catch (\Throwable $e) {
            Notification::make()->title('Generation failed')->body($e->getMessage())->danger()->send();
        }
        $this->loading = false;
    }

    public function saveSection(): void
    {
        if (!$this->selectedTypeSlug) return;

        $manager = $this->getSectionManager();
        if ($manager) {
            $manager->save($this->selectedTypeSlug, $this->formFields);
            $this->currentData = $this->formFields;
            Notification::make()->title('Section saved!')->success()->send();
        }
    }

    public function resetSection(): void
    {
        if (!$this->selectedTypeSlug) return;

        $manager = $this->getSectionManager();
        if ($manager) {
            $manager->reset($this->selectedTypeSlug);
            $this->currentData = null;
            $this->formFields = [];
            Notification::make()->title('Section reset to defaults')->success()->send();
        }
    }

    public function registerPage(): void
    {
        if (!$this->selectedTypeSlug) return;

        $label = $this->getTypeOptions($this->activeTab)[$this->selectedTypeSlug] ?? $this->selectedTypeSlug;
        $manager = $this->getSectionManager();
        if ($manager) {
            $manager->registerPage($this->selectedTypeSlug, $label);
            $this->loadRegisteredTypes();
            Notification::make()->title("Registered: {$label}")->success()->send();
        }
    }

    public function unregisterPage(): void
    {
        if (!$this->selectedTypeSlug) return;

        $manager = $this->getSectionManager();
        if ($manager) {
            $manager->unregisterPage($this->selectedTypeSlug);
            $this->loadRegisteredTypes();
            Notification::make()->title('Unregistered')->success()->send();
        }
    }
}
