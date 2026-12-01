<?php

namespace App\Policies;

use App\Models\InternalStaffAccount;
use App\Models\SchoolSetting;
use App\Models\User;

class InternalStaffAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('staff.internal_accounts.view');
    }

    public function view(User $user, InternalStaffAccount $account): bool
    {
        return $user->can('staff.internal_accounts.view')
            && $account->school_id === SchoolSetting::query()
                ->where('singleton_key', 'primary')
                ->value('id');
    }

    public function create(User $user): bool
    {
        return $user->can('staff.internal_accounts.manage');
    }

    public function update(User $user, InternalStaffAccount $account): bool
    {
        return $user->can('staff.internal_accounts.manage')
            && $account->school_id === SchoolSetting::query()
                ->where('singleton_key', 'primary')
                ->value('id');
    }

    public function manageStatus(User $user, InternalStaffAccount $account): bool
    {
        return $this->update($user, $account);
    }

    public function resetPassword(User $user, InternalStaffAccount $account): bool
    {
        return $this->update($user, $account);
    }
}
