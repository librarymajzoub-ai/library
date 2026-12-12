<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUnifiedProductCatalogEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('features.unified_product_catalog', false), 404);

        return $next($request);
    }
}
