<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class UseBuiltAssetsForPreview
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $direct = in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]'], true)
            && ! $request->headers->has('X-Forwarded-Host')
            && ! $request->headers->has('X-Forwarded-Proto')
            && ! $request->headers->has('Forwarded');

        if (! app()->environment('preview') && (! app()->environment('local') || $direct)) {
            return $next($request);
        }

        // A remote browser cannot reach the developer's loopback Vite server.
        $original = Vite::getFacadeRoot();
        $preview = clone $original;
        $preview->useHotFile(storage_path('framework/preview.hot'))
            ->createAssetPathsUsing(fn (string $path): string => '/'.ltrim($path, '/'));

        Vite::swap($preview);
        try {
            return $next($request);
        } finally {
            Vite::swap($original);
        }
    }
}
