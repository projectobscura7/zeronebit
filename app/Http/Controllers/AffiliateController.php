<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AffiliateController extends Controller
{
    public function redirect(Product $product, Request $request)
    {
        if (empty($product->amazon_link)) {
            abort(404);
        }

        // Log affiliate click
        try {
            DB::table('affiliate_clicks')->insert([
                'product_id' => $product->id,
                'link_type' => 'amazon',
                'source_url' => $request->header('referer'),
                'ip_hash' => hash('sha256', $request->ip()),
                'session_id' => $request->session()->getId(),
                'created_at' => now(),
            ]);

            $product->increment('click_count');
        } catch (\Throwable) {
            // Silent fail
        }

        return redirect()->away($product->amazon_link);
    }
}
