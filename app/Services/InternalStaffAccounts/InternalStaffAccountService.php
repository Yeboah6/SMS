<?php

namespace App\Services\InternalStaffAccounts;

use App\Models\InternalStaffAccount;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InternalStaffAccountService
{
    public function __construct(private InternalEmailGeneratorService $generator) {}

    public function generateFor(Staff $staff): InternalStaffAccount
    {
        return $this->generator->generate($staff);
    }

    public function updateAddress(InternalStaffAccount $account, string $address): InternalStaffAccount
    {
        return DB::transaction(function () use ($account, $address): InternalStaffAccount {
            $account = InternalStaffAccount::query()->lockForUpdate()->findOrFail($account->id);
            $domain = $account->school->internal_email_domain;
            [$username, $providedDomain] = array_pad(explode('@', strtolower(trim($address)), 2), 2, null);

            if ($providedDomain !== $domain || $username === null) {
                throw ValidationException::withMessages([
                    'internal_email' => 'Use an address on this school’s configured internal domain.',
                ]);
            }

            if (
                InternalStaffAccount::query()
                    ->where('school_id', $account->school_id)
                    ->where('username', $username)
                    ->where('id', '<>', $account->id)
                    ->exists()
                || User::query()
                    ->whereRaw('LOWER(email) = ?', [strtolower($address)])
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'internal_email' => 'This internal address is already in use.',
                ]);
            }

            $account->update([
                'username' => $username,
                'internal_email' => $username.'@'.$domain,
            ]);

            return $account->refresh();
        });
    }
}
