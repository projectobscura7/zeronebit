<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ReviewsController extends Controller
{
    public function __invoke(Request $request)
    {
        $type = $request->get('type', 'all');

        $query = Product::with(['productType', 'productCategory', 'seo'])
            ->when($type !== 'all', fn($q) => $q->where('type', $type))
            ->when($request->search, fn($q) => $q->where(function ($s) use ($request) {
                $s->where('title', 'like', "%{$request->search}%")
                  ->orWhere('brand', 'like', "%{$request->search}%");
            }))
            ->when($request->brand, fn($q) => $q->where('brand', $request->brand))
            ->when($request->min_rating, fn($q) => $q->where('rating', '>=', (float) $request->min_rating))
            ->latest('created_at');

        $products = $query->paginate(12)->appends($request->query());

        $cameraCount = Product::where('type', 'camera')->count();
        $lensCount = Product::where('type', 'lens')->count();
        $accessoryCount = Product::where('type', 'accessory')->count();
        $totalCount = $cameraCount + $lensCount + $accessoryCount;

        $brands = Product::distinct()->pluck('brand')->filter()->sort()->values();
        $editorPick = Product::with('productType')->whereNotNull('rating')
            ->where('rating', '>=', 4.5)->latest()->first();

        return view('pages.templates.reviews', compact(
            'products', 'type', 'totalCount', 'cameraCount', 'lensCount', 'accessoryCount',
            'brands', 'editorPick'
        ));
    }
}
