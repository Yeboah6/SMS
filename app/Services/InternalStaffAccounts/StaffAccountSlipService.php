<?php

namespace App\Services\InternalStaffAccounts;

use App\Models\InternalStaffAccount;

class StaffAccountSlipService
{
    /** @return array<string, string|null> */
    public function details(InternalStaffAccount $account): array
    {
        $account->loadMissing(['user.staff', 'school']);

        return [
            'schoolName' => $account->school->school_name,
            'staffName' => $account->user->name,
            'staffNumber' => $account->user->staff?->staff_number,
            'internalEmail' => $account->internal_email,
            'status' => $account->status,
        ];
    }
}
