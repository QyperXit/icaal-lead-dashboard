<?php

namespace App\Http\Middleware;

use App\Enums\Portal;
use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortal
{
    /**
     * Used as portal:management or portal:installer, and as portal:management,admin for admin-only pages.
     * It runs before route model binding, so a refused user gets 403 before any record is looked up.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $portal, ?string $role = null): Response
    {
        $user = $request->user();

        abort_unless($user?->portal === Portal::from($portal), 403, 'This page belongs to the other portal.');

        if ($user->portal === Portal::Installer) {
            abort_unless($user->installer()->exists(), 403, 'Your installer business no longer has access.');
        }

        if ($role !== null) {
            abort_unless($user->role === Role::from($role), 403, 'Only admins can manage users.');
        }

        return $next($request);
    }
}
