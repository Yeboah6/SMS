<?php

namespace App\Services\InternalStaffAccounts;

use App\Models\InternalStaffAccount;
use App\Models\SchoolSetting;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\StaffInternalAccountCreatedNotification;
use App\Services\StaffDirectoryService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InternalEmailGeneratorService
{
    public function generate(Staff $staff): InternalStaffAccount
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($staff): InternalStaffAccount {
                    $staff = Staff::query()
                        ->with('user.roles')
                        ->lockForUpdate()
                        ->findOrFail($staff->getKey());

                    $user = $staff->user;

                    if (! $user || ! $user->roles->pluck('name')->contains(
                        fn (string $role): bool => in_array($role, StaffDirectoryService::LINKABLE_ROLES, true),
                    )) {
                        throw ValidationException::withMessages([
                            'staff' => 'An eligible staff member linked to a user account is required.',
                        ]);
                    }

                    $school = SchoolSetting::query()
                        ->where('singleton_key', 'primary')
                        ->lockForUpdate()
                        ->first();

                    if (! $school) {
                        $school = SchoolSetting::query()->create([
                            'singleton_key' => 'primary',
                            'school_name' => config('app.name'),
                        ]);
                    }

                    $existing = InternalStaffAccount::query()
                        ->where('user_id', $user->id)
                        ->first();

                    if ($existing) {
                        return $existing;
                    }

                    if (! $school->internal_email_domain) {
                        $domain = Str::slug($school->school_name);
                        $school->forceFill([
                            'internal_email_domain' => ($domain !== '' ? $domain : 'school').'.school',
                        ])->save();
                    }

                    $username = $this->availableUsername($school, $user->name);
                    $email = $username.'@'.$school->internal_email_domain;
                    $now = now();
                    $status = $staff->status === 'active' ? 'active' : 'inactive';

                    $account = InternalStaffAccount::query()->create([
                        'school_id' => $school->id,
                        'user_id' => $user->id,
                        'username' => $username,
                        'internal_email' => $email,
                        'status' => $status,
                        'must_change_password' => true,
                        'activated_at' => $status === 'active' ? $now : null,
                        'deactivated_at' => $status === 'inactive' ? $now : null,
                        'created_by' => Auth::id(),
                    ]);

                    $user->forceFill(['must_change_password' => true])->save();

                    Notification::send(
                        $user,
                        new StaffInternalAccountCreatedNotification($account->internal_email),
                    );

                    return $account;
                }, 3);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 2) {
                    throw $exception;
                }
            }
        }

        throw new \LogicException('The staff identity could not be generated.');
    }

    private function availableUsername(SchoolSetting $school, string $name): string
    {
        $base = Str::slug($name, '.');
        $base = trim(Str::substr($base !== '' ? $base : 'staff', 0, 64), '.');
        $candidate = $base;
        $suffix = 2;

        while (InternalStaffAccount::query()
            ->where('school_id', $school->id)
            ->where('username', $candidate)
            ->exists() || User::query()
            ->whereRaw('LOWER(email) = ?', [
                Str::lower($candidate.'@'.$school->internal_email_domain),
            ])
            ->exists()) {
            $ending = (string) $suffix++;
            $candidate = Str::substr($base, 0, 64 - Str::length($ending)).$ending;
        }

        return $candidate;
    }
}
