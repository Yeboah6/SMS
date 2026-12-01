<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    public function edit(Request $request): Response
    {
        $internalEmail = $request->user()->internalStaffAccount?->internal_email;

        return Inertia::render($internalEmail ? 'Auth/FirstLogin' : 'Auth/Password', [
            'forced' => (bool) $request->user()->must_change_password,
            'internalEmail' => $internalEmail,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                'different:current_password',
                Password::min(8)->letters()->numbers(),
            ],
        ]);

        $user = $request->user();
        $wasForced = (bool) $user->must_change_password;

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();
        $user->internalStaffAccount?->forceFill(['must_change_password' => false])->save();

        return $wasForced
            ? to_route('dashboard')->with('status', 'Password changed. Welcome!')
            : back()->with('status', 'Password updated.');
    }
}
