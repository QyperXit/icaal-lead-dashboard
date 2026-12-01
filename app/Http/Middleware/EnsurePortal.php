<?php

namespace App\Http\Middleware;

use App\Enums\Portal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortal
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $portal): Response
    {
        $user = $request->user();

        abort_unless($user?->portal === Portal::from($portal), 403, 'This page belongs to the other portal.');

        if ($user->portal === Portal::Installer) {
            abort_unless($user->installer()->exists(), 403, 'Your installer business no longer has access.');
        }

        return $next($request);
    }
}
