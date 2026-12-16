<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductGroup;
use Illuminate\Support\Facades\Cache;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController extends Controller
{
    public function index()
    {
        $sitemap = Cache::remember('sitemap', 86400, function () {
            $sitemap = Sitemap::create();

            $sitemap->add(Url::create('/')
                ->setPriority(1.0)
                ->setChangeFrequency('daily'));

            foreach (Category::all() as $cat) {
                $sitemap->add(Url::create($cat->url())
                    ->setPriority(0.9)
                    ->setChangeFrequency('weekly'));
            }

            foreach (ProductGroup::orderBy('sort_order')->get() as $group) {
                $sitemap->add(Url::create($group->archiveUrl())
                    ->setLastModificationDate($group->updated_at)
                    ->setPriority(0.9)
                    ->setChangeFrequency('weekly'));
            }

            foreach (Product::all() as $product) {
                $sitemap->add(Url::create($product->url())
                    ->setLastModificationDate($product->updated_at)
                    ->setPriority(0.8)
                    ->setChangeFrequency('monthly'));
            }

            foreach (Page::where('status', 'published')->whereNotIn('slug', ['Home', 'home', 'sitemap'])->get() as $page) {
                $sitemap->add(Url::create($page->url())
                    ->setPriority(0.5)
                    ->setChangeFrequency('monthly'));
            }

            return $sitemap->render();
        });

        return response($sitemap, 200, ['Content-Type' => 'application/xml']);
    }
}
