<?php

namespace App\ViewComposers;

use App\Models\Page;
use App\Models\ProductGroup;
use Illuminate\View\View;

class HeaderComposer
{
    /**
     * Share navigation data with the header/footer layouts.
     */
    public function compose(View $view): void
    {
        // Product groups for archive routes (cameras, lenses, accessories)
        $navGroups = ProductGroup::with([
            'types' => function ($q) { $q->orderBy('sort_order'); },
            'categories' => function ($q) { $q->orderBy('sort_order'); },
            'tiers' => function ($q) { $q->orderBy('sort_order'); },
        ])->orderBy('sort_order')->get();

        // Root-level CMS pages for header navigation
        $navPages = Page::published()
            ->inHeader()
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('sort_order')
            ->get();

        // CMS pages for footer
        $footerPages = Page::published()
            ->inFooter()
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('sort_order')
            ->get();

        $view->with(compact('navGroups', 'navPages', 'footerPages'));
    }
}
