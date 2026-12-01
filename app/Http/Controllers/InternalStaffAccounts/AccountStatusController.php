<?php

namespace App\Http\Controllers\InternalStaffAccounts;

use App\Http\Controllers\Controller;
use App\Http\Requests\InternalStaffAccounts\ResetStaffPasswordRequest;
use App\Models\InternalStaffAccount;
use App\Notifications\StaffPasswordResetNotification;
use App\Services\StaffDirectoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountStatusController extends Controller
{
    public function resetPassword(
        ResetStaffPasswordRequest $request,
        InternalStaffAccount $internalStaffAccount,
        StaffDirectoryService $staffDirectory,
    ): RedirectResponse {
        $this->authorize('resetPassword', $internalStaffAccount);
        $user = $staffDirectory->resetPassword($internalStaffAccount);
        $user->notify(new StaffPasswordResetNotification);

        return back()->with('status', 'Password reset to the configured default. The staff member must choose a new password on next sign-in.');
    }

    public function update(Request $request, InternalStaffAccount $internalStaffAccount): RedirectResponse
    {
        $this->authorize('manageStatus', $internalStaffAccount);
        $status = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ])['status'];

        DB::transaction(function () use ($internalStaffAccount, $status): void {
            $account = InternalStaffAccount::query()->lockForUpdate()->findOrFail($internalStaffAccount->id);

            if ($status === 'active' && $account->user->staff?->status !== 'active') {
                throw ValidationException::withMessages([
                    'status' => 'An inactive staff profile cannot have an active internal identity.',
                ]);
            }

            $account->forceFill([
                'status' => $status,
                'activated_at' => $status === 'active' ? now() : $account->activated_at,
                'deactivated_at' => $status === 'inactive' ? now() : null,
            ])->save();
        });

        return back()->with('status', $status === 'active' ? 'Staff identity activated.' : 'Staff identity deactivated.');
    }
}
