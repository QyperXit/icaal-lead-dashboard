<?php

namespace App\Http\Controllers;

use App\Enums\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PortalHomeController extends Controller
{
    /**
     * Fortify sends every login and password reset to /dashboard; this sends the user on to their own portal.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        return to_route(match ($request->user()?->portal) {
            Portal::Installer => 'installer.home',
            default => 'manage.home',
        });
    }
}
