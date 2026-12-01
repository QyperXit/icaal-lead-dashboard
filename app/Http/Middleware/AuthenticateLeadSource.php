<?php

namespace App\Http\Middleware;

use App\Models\LeadSource;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The caller sends its key in the X-Api-Key header. The matching source is attached to the
 * request, so the lead's "source" comes from the key, never from the body.
 */
class AuthenticateLeadSource
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-Api-Key');
        $source = is_string($key) && $key !== '' ? LeadSource::findByKey($key) : null;

        if ($source === null) {
            return response()->json(['message' => 'Missing or invalid API key. Send it in the X-Api-Key header.'], 401);
        }

        $source->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('leadSource', $source);

        return $next($request);
    }
}
