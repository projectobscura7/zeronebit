<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;

class TrackPageViews
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($request->isMethod('GET') && !$request->is('admin*') && !$request->is('livewire*') && !$request->is('_*')) {
            try {
                $route = $request->route();
                $entityType = null;
                $entityId = null;

                if ($route) {
                    $name = $route->getName();
                    if ($name && preg_match('/^(cameras|lenses|accessories)\.(show|index)$/', $name, $m)) {
                        $entityType = rtrim($m[1], 's');
                    } elseif ($name === 'categories.show') {
                        $entityType = 'category';
                    } elseif ($name === 'home') {
                        $entityType = 'page';
                        $entityId = 0;
                    } elseif ($name === 'search') {
                        $entityType = 'search';
                    }

                    if ($entityType && in_array($entityType, ['camera','lens','accessory'])) {
                        $entityId = $route->parameter('product')?->id ?? $route->parameter('id');
                    }
                    if ($entityType === 'category') {
                        $entityId = $route->parameter('category')?->id;
                    }
                }

                PageView::create([
                    'url' => $request->fullUrl(),
                    'route_name' => $route?->getName(),
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'ip_hash' => hash('sha256', $request->ip()),
                    'user_agent' => $request->userAgent(),
                    'referer' => $request->header('referer'),
                    'session_id' => $request->session()->getId(),
                    'created_at' => now(),
                ]);

                // Increment product view count
                if ($entityId && in_array($entityType, ['camera','lens','accessory'])) {
                    \App\Models\Product::where('id', $entityId)->increment('view_count', 1, ['last_viewed_at' => now()]);
                }
            } catch (\Throwable) {
                // Silent fail — never break the page for analytics
            }
        }

        return $response;
    }
}
