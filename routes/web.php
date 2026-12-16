<?php

use App\Http\Controllers\AffiliateController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReviewsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TaxonomyController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/cameras', [ProductController::class, 'indexCameras'])->name('cameras.index');
Route::get('/lenses', [ProductController::class, 'indexLenses'])->name('lenses.index');
Route::get('/accessories', [ProductController::class, 'indexAccessories'])->name('accessories.index');
Route::get('/gear/{group:slug}', [ProductController::class, 'indexGroup'])->name('gear.index');
Route::get('/cameras/{product:slug}', [ProductController::class, 'showCamera'])->name('cameras.show');
Route::get('/lenses/{product:slug}', [ProductController::class, 'showLens'])->name('lenses.show');
Route::get('/accessories/{product:slug}', [ProductController::class, 'showAccessory'])->name('accessories.show');
Route::get('/products/{product:slug}', [ProductController::class, 'showGear'])->name('products.show');

Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/types/{productType:slug}', [TaxonomyController::class, 'type'])->name('taxonomy.type');
Route::get('/product-categories/{productCategory:slug}', [TaxonomyController::class, 'category'])->name('taxonomy.category');
Route::get('/tiers/{productTier:slug}', [TaxonomyController::class, 'tier'])->name('taxonomy.tier');

Route::get('/search', \App\Livewire\SearchResults::class)->name('search');
Route::get('/reviews', ReviewsController::class)->name('reviews');

Route::get('/search-live', function() {
    return \App\Models\Product::where('title','LIKE','%'.request()->q.'%')
        ->select('id','slug','title','type','brand','rating','specs')->limit(10)->get();
});

Route::get('/out/{product}', [AffiliateController::class, 'redirect'])->name('out.redirect');

Route::get('/sitemap.xml', [SitemapController::class, 'index']);

// Dynamic page routing — must be last. Excludes reserved paths.
Route::get('/blog/ajax', [PageController::class, 'blogAjax'])->name('blog.ajax');
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '^(?!admin|api|livewire|filament|dashboard|profile|out|search|_debugbar|_ignition|sanctum|broadcasting|storage|images|assets|fonts|css|js|build|vendor).*$')
    ->name('page.show');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
