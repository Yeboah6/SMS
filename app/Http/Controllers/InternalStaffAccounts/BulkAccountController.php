<?php

namespace App\Http\Controllers\InternalStaffAccounts;

use App\Http\Controllers\Controller;
use App\Http\Requests\InternalStaffAccounts\BulkGenerateAccountsRequest;
use App\Models\Staff;
use App\Services\InternalStaffAccounts\BulkStaffAccountService;
use App\Services\StaffDirectoryService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BulkAccountController extends Controller
{
    public function index(): Response
    {
        abort_unless(request()->user()->can('staff.internal_accounts.manage'), 403);

        $staff = Staff::query()
            ->whereNotNull('user_id')
            ->whereDoesntHave('internalStaffAccount')
            ->with('user.roles')
            ->orderBy('name')
            ->get()
            ->filter(fn (Staff $member): bool => in_array(
                StaffDirectoryService::roleOf($member->user),
                StaffDirectoryService::LINKABLE_ROLES,
                true,
            ))
            ->map(fn (Staff $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'staffNumber' => $member->staff_number,
                'role' => StaffDirectoryService::roleOf($member->user),
            ])
            ->values();

        return Inertia::render('InternalStaffAccounts/BulkGeneration/Index', ['staff' => $staff]);
    }

    public function store(
        BulkGenerateAccountsRequest $request,
        BulkStaffAccountService $bulk,
    ): RedirectResponse {
        $accounts = $bulk->generate($request->validated('staff_ids'));

        return to_route('internal-staff-accounts.index')
            ->with('status', count($accounts).' new staff identities generated.');
    }
}
