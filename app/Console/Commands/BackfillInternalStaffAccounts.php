<?php

namespace App\Console\Commands;

use App\Models\Staff;
use App\Services\InternalStaffAccounts\InternalEmailGeneratorService;
use App\Services\StaffDirectoryService;
use Illuminate\Console\Command;

class BackfillInternalStaffAccounts extends Command
{
    protected $signature = 'staff:backfill-internal-accounts';

    protected $description = 'Generate internal school identities for eligible staff without one';

    public function handle(InternalEmailGeneratorService $generator): int
    {
        $generated = 0;

        Staff::query()
            ->whereNotNull('user_id')
            ->whereHas('user.roles', fn ($roles) => $roles->whereIn('name', StaffDirectoryService::LINKABLE_ROLES))
            ->whereDoesntHave('internalStaffAccount')
            ->orderBy('id')
            ->chunkById(100, function ($staffMembers) use ($generator, &$generated): void {
                foreach ($staffMembers as $staff) {
                    $generator->generate($staff);
                    $generated++;
                }
            });

        $this->info("Generated {$generated} internal staff identities.");

        return self::SUCCESS;
    }
}
