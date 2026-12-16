<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HandleRedirects
{
    public function handle(Request $request, Closure $next)
    {
        $rawPath = '/' . ltrim($request->getPathInfo(), '/');
        $path = $rawPath === '/' ? '/' : rtrim($rawPath, '/');

        if ($path === '/') {
            return $next($request);
        }

        // Stored redirects are normalized without trailing slashes, so both
        // /old-path and /old-path/ resolve through the same lookup.
        $redirect = Cache::remember("redirect:{$path}", 86400, function () use ($path) {
            return Redirect::where('old_path', $path)->first();
        });

        if ($redirect) {
            $target = $redirect->new_path;

            // Guard against a stored row that maps a path to itself, and only
            // redirect safe methods so POST bodies are never replayed.
            if ($target !== $path && in_array($request->method(), ['GET', 'HEAD'], true)) {
                return redirect($target, $redirect->status_code ?: 301);
            }
        }

        // Canonicalize trailing-slash URLs to their non-slash form.
        if ($rawPath !== $path && in_array($request->method(), ['GET', 'HEAD'], true)) {
            $target = $path;

            if ($request->getQueryString()) {
                $target .= '?' . $request->getQueryString();
            }

            return redirect($target, 301);
        }

        return $next($request);
    }
}
