<?php

namespace App\Http\Controllers\InternalStaffAccounts;

use App\Http\Controllers\Controller;
use App\Http\Requests\InternalStaffAccounts\GenerateAccountRequest;
use App\Http\Requests\InternalStaffAccounts\UpdateInternalAccountRequest;
use App\Models\Department;
use App\Models\InternalStaffAccount;
use App\Models\SchoolSetting;
use App\Models\Staff;
use App\Services\InternalStaffAccounts\InternalEmailGeneratorService;
use App\Services\InternalStaffAccounts\InternalStaffAccountService;
use App\Services\StaffDirectoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InternalStaffAccountController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', InternalStaffAccount::class);
        $schoolId = SchoolSetting::query()->where('singleton_key', 'primary')->value('id');
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('InternalStaffAccounts/Accounts/Index', [
            'accounts' => InternalStaffAccount::query()
                ->where('school_id', $schoolId)
                ->with([
                    'user:id,name',
                    'user.staff:id,user_id,staff_number,department_id,designation_id',
                    'user.staff.department:id,name',
                    'user.staff.designation:id,name',
                    'user.roles:id,name',
                ])
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('internal_email', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($users) => $users
                                ->where('name', 'like', "%{$search}%")
                                ->orWhereHas('staff', fn ($staff) => $staff->where('staff_number', 'like', "%{$search}%")));
                    });
                })
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
                ->when($request->filled('department_id'), fn ($query) => $query->whereHas('user.staff', fn ($staff) => $staff->where('department_id', $request->integer('department_id'))))
                ->when($request->filled('role'), fn ($query) => $query->whereHas('user.roles', fn ($roles) => $roles->where('name', $request->string('role')->toString())))
                ->orderBy('internal_email')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (InternalStaffAccount $account): array => [
                    'id' => $account->id,
                    'internalEmail' => $account->internal_email,
                    'status' => $account->status,
                    'mustChangePassword' => $account->must_change_password,
                    'name' => $account->user->name,
                    'staffNumber' => $account->user->staff?->staff_number,
                    'department' => $account->user->staff?->department?->name,
                    'designation' => $account->user->staff?->designation?->name,
                    'roles' => $account->user->roles->pluck('name')->all(),
                ]),
            'filters' => [
                'search' => $search,
                'status' => $request->string('status')->toString(),
                'department_id' => $request->string('department_id')->toString(),
                'role' => $request->string('role')->toString(),
            ],
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'roles' => StaffDirectoryService::LINKABLE_ROLES,
            'can' => [
                'manage' => $request->user()->can('staff.internal_accounts.manage'),
                'export' => $request->user()->can('staff.internal_accounts.export'),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('staff.internal_accounts.export'), 403);
        $schoolId = SchoolSetting::query()->where('singleton_key', 'primary')->value('id');

        return response()->streamDownload(function () use ($schoolId): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Staff name', 'Staff number', 'Internal address', 'Role', 'Department', 'Status'], ',', '"', '');

            InternalStaffAccount::query()
                ->where('school_id', $schoolId)
                ->with(['user.roles', 'user.staff.department'])
                ->orderBy('internal_email')
                ->chunkById(200, function ($accounts) use ($output): void {
                    foreach ($accounts as $account) {
                        $fields = [
                            $account->user->name,
                            $account->user->staff?->staff_number,
                            $account->internal_email,
                            $account->user->roles->pluck('name')->implode(', '),
                            $account->user->staff?->department?->name,
                            $account->status,
                        ];
                        $fields = array_map(
                            fn (?string $value): string => preg_match('/^[=+\-@]/', (string) $value)
                                ? "'".$value
                                : (string) $value,
                            $fields,
                        );
                        fputcsv($output, $fields, ',', '"', '');
                    }
                });

            fclose($output);
        }, 'internal-staff-accounts.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function settings(Request $request): Response
    {
        $this->authorize('viewAny', InternalStaffAccount::class);
        $domain = SchoolSetting::query()
            ->where('singleton_key', 'primary')
            ->value('internal_email_domain');

        return Inertia::render('InternalStaffAccounts/Settings/Index', ['domain' => $domain]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', InternalStaffAccount::class);

        return Inertia::render('InternalStaffAccounts/Accounts/Create', [
            'staff' => Staff::query()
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
                ->values(),
        ]);
    }

    public function store(GenerateAccountRequest $request, InternalEmailGeneratorService $generator): RedirectResponse
    {
        $staff = Staff::query()->findOrFail($request->integer('staff_id'));
        $account = $generator->generate($staff);

        return to_route('internal-staff-accounts.show', $account)
            ->with('status', 'Internal school identity generated.')
            ->with('generated_internal_email', $account->internal_email);
    }

    public function show(InternalStaffAccount $internalStaffAccount): Response
    {
        $this->authorize('view', $internalStaffAccount);
        $internalStaffAccount->load(['user.staff.department', 'user.staff.designation', 'user.roles']);

        return Inertia::render('InternalStaffAccounts/Accounts/Show', [
            'account' => [
                'id' => $internalStaffAccount->id,
                'internalEmail' => $internalStaffAccount->internal_email,
                'username' => $internalStaffAccount->username,
                'status' => $internalStaffAccount->status,
                'mustChangePassword' => $internalStaffAccount->must_change_password,
                'lastLoginAt' => $internalStaffAccount->last_login_at?->toDateTimeString(),
                'name' => $internalStaffAccount->user->name,
                'personalEmail' => $internalStaffAccount->user->email,
                'staffNumber' => $internalStaffAccount->user->staff?->staff_number,
                'department' => $internalStaffAccount->user->staff?->department?->name,
                'designation' => $internalStaffAccount->user->staff?->designation?->name,
                'roles' => $internalStaffAccount->user->roles->pluck('name')->all(),
                'staffId' => $internalStaffAccount->user->staff?->id,
            ],
            'can' => ['manage' => request()->user()->can('staff.internal_accounts.manage')],
        ]);
    }

    public function edit(InternalStaffAccount $internalStaffAccount): Response
    {
        $this->authorize('update', $internalStaffAccount);

        return Inertia::render('InternalStaffAccounts/Accounts/Edit', [
            'account' => [
                'id' => $internalStaffAccount->id,
                'internalEmail' => $internalStaffAccount->internal_email,
                'name' => $internalStaffAccount->user->name,
            ],
        ]);
    }

    public function update(
        UpdateInternalAccountRequest $request,
        InternalStaffAccount $internalStaffAccount,
        InternalStaffAccountService $service,
    ): RedirectResponse {
        $this->authorize('update', $internalStaffAccount);
        $account = $service->updateAddress(
            $internalStaffAccount,
            $request->validated('internal_email'),
        );

        return to_route('internal-staff-accounts.show', $account)->with('status', 'Internal identity updated.');
    }
}
