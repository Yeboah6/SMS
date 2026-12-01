<?php

namespace App\Http\Controllers\InternalStaffAccounts;

use App\Http\Controllers\Controller;
use App\Models\InternalStaffAccount;
use App\Services\InternalStaffAccounts\StaffAccountSlipService;
use Inertia\Inertia;
use Inertia\Response;

class AccountSlipController extends Controller
{
    public function show(
        InternalStaffAccount $internalStaffAccount,
        StaffAccountSlipService $slips,
    ): Response {
        $this->authorize('view', $internalStaffAccount);

        return Inertia::render('InternalStaffAccounts/AccountSlips/Show', [
            'slip' => $slips->details($internalStaffAccount),
        ]);
    }
}
