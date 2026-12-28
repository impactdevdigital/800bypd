<?php

namespace App\Http\Middleware;

use App\Support\Analytics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Records storefront visits and cart contents after the response has been sent. */
class TrackVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($request->is('admin', 'admin/*', 'up', 'paystack/*', 'storage/*', 'sitemap.xml', 'robots.txt')) {
            return;
        }

        Analytics::record($request, $response);
    }
}
