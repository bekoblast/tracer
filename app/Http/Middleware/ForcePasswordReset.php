<?php

namespace App\Http\Middleware;

use App\Filament\Pages\SetPassword;
use Closure;
use Illuminate\Http\Request;

/**
 * Redirects any authenticated user flagged must_reset_password to the
 * SetPassword page until they choose a new password. The reset page and
 * logout are exempt so they can't get stuck in a loop.
 */
class ForcePasswordReset
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->must_reset_password) {
            $exempt = $request->routeIs('filament.admin.pages.set-password')
                || $request->routeIs('filament.admin.auth.logout');

            if (! $exempt) {
                return redirect(SetPassword::getUrl());
            }
        }

        return $next($request);
    }
}
