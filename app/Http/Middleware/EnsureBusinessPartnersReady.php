<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessPartnersReady
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Schema::hasTable('partners') && Schema::hasTable('partner_links') && Schema::hasTable('partner_activity_logs')) {
            return $next($request);
        }

        $message = 'Business Partners is not initialized yet. Apply the Business Partners migration after verifying a database backup.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 503);
        }

        return redirect()->route('dashboard')->with('error', $message);
    }
}
