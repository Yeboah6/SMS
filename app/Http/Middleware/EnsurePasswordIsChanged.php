<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $internalAccount = $user->internalStaffAccount()->with('user.staff')->first();

            if (
                $internalAccount
                && ($internalAccount->status !== 'active' || $internalAccount->user->staff?->status !== 'active')
            ) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'login' => 'This staff account is inactive. Contact your school administrator.',
                ]);
            }
        }

        if (! $user || ! $user->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs('profile.password.*', 'logout')) {
            return $next($request);
        }

        return redirect()->route('profile.password.edit');
    }
}
