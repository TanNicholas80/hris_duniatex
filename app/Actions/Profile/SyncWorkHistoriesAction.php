<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;
use App\Services\ProfileCompletenessService;
use Illuminate\Support\Facades\DB;

class SyncWorkHistoriesAction
{
    public function __construct(
        private readonly ProfileCompletenessService $completenessService,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $workHistories
     */
    public function execute(User $user, array $workHistories): void
    {
        DB::transaction(function () use ($user, $workHistories): void {
            $user->workHistories()->delete();

            $sortOrder = 1;
            foreach ($workHistories as $row) {
                $company = trim((string) ($row['company_name_address'] ?? ''));
                if ($company === '') {
                    continue;
                }

                $user->workHistories()->create([
                    'start_year' => (int) $row['start_year'],
                    'end_year' => filled($row['end_year'] ?? null) ? (int) $row['end_year'] : null,
                    'company_name_address' => $company,
                    'position' => trim((string) $row['position']),
                    'salary_and_benefits' => filled($row['salary_and_benefits'] ?? null) ? trim((string) $row['salary_and_benefits']) : null,
                    'reason_for_leaving' => filled($row['reason_for_leaving'] ?? null) ? trim((string) $row['reason_for_leaving']) : null,
                    'sort_order' => $sortOrder++,
                ]);
            }

            $this->completenessService->recalculate($user);
        });
    }
}
