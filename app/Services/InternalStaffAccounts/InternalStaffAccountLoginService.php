<?php

namespace App\Services\InternalStaffAccounts;

use App\Models\InternalStaffAccount;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InternalStaffAccountLoginService
{
    public function isInternalAddress(string $login): bool
    {
        return InternalStaffAccount::query()
            ->whereRaw('LOWER(internal_email) = ?', [Str::lower($login)])
            ->exists();
    }

    public function authenticate(string $login, #[\SensitiveParameter] string $password): ?User
    {
        $account = InternalStaffAccount::query()
            ->active()
            ->whereRaw('LOWER(internal_email) = ?', [Str::lower($login)])
            ->with(['user.staff'])
            ->first();

        if (
            ! $account
            || ! $account->user
            || ! $account->user->staff
            || $account->user->staff->status !== 'active'
            || ! Hash::check($password, $account->user->password)
        ) {
            return null;
        }

        $account->forceFill(['last_login_at' => now()])->save();

        return $account->user;
    }
}
