<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;
use App\Services\ProfileCompletenessService;
use Illuminate\Support\Facades\DB;

class SyncOrganizationsAction
{
    public function __construct(
        private readonly ProfileCompletenessService $completenessService,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $organizations
     */
    public function execute(User $user, array $organizations): void
    {
        DB::transaction(function () use ($user, $organizations): void {
            $user->organizations()->delete();

            foreach ($organizations as $row) {
                $orgName = trim((string) ($row['organization_name'] ?? ''));
                if ($orgName === '') {
                    continue;
                }

                $user->organizations()->create([
                    'organization_name' => $orgName,
                    'type' => filled($row['type'] ?? null) ? trim((string) $row['type']) : null,
                    'year' => filled($row['year'] ?? null) ? (int) $row['year'] : null,
                    'position' => filled($row['position'] ?? null) ? trim((string) $row['position']) : null,
                    'is_active' => (bool) ($row['is_active'] ?? false),
                ]);
            }

            $this->completenessService->recalculate($user);
        });
    }
}
