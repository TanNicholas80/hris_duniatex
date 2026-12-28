<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateContractAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): EmployeeProfile
    {
        return DB::transaction(function () use ($user, $data): EmployeeProfile {
            $profile = $user->profile()->with('nationality')->firstOrCreate(['user_id' => $user->id]);
            $isWna = (bool) $profile->nationality?->requires_country;

            $profile->update([
                'contract_start_date' => $data['contract_start_date'],
                'contract_end_date' => filled($data['contract_end_date'] ?? null) ? $data['contract_end_date'] : null,
                'salary' => (float) $data['salary'],
                'leave_entitlement' => $isWna && filled($data['leave_entitlement'] ?? null)
                    ? trim((string) $data['leave_entitlement'])
                    : null,
                'accommodation_allowance' => $isWna && filled($data['accommodation_allowance'] ?? null)
                    ? (float) $data['accommodation_allowance']
                    : null,
                'facility_house' => $isWna && (bool) ($data['facility_house'] ?? false),
                'facility_car' => $isWna && (bool) ($data['facility_car'] ?? false),
                'bank_name' => trim((string) $data['bank_name']),
                'bank_account_number' => trim((string) $data['bank_account_number']),
            ]);

            return $profile->fresh();
        });
    }
}
