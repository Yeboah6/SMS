<?php

namespace App\Services\InternalStaffAccounts;

use App\Models\InternalStaffAccount;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;

class BulkStaffAccountService
{
    public function __construct(private InternalEmailGeneratorService $generator) {}

    /**
     * @param  list<int>  $staffIds
     * @return list<InternalStaffAccount>
     */
    public function generate(array $staffIds): array
    {
        return DB::transaction(function () use ($staffIds): array {
            $staffMembers = Staff::query()
                ->whereIn('id', $staffIds)
                ->whereNotNull('user_id')
                ->whereDoesntHave('internalStaffAccount')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            return $staffMembers
                ->map(fn (Staff $staff): InternalStaffAccount => $this->generator->generate($staff))
                ->all();
        }, 3);
    }
}
