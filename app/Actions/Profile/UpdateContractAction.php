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
            $updates = [];

            if (array_key_exists('contract_start_date', $data)) {
                $updates['contract_start_date'] = $data['contract_start_date'];
                $updates['contract_end_date'] = filled($data['contract_end_date'] ?? null) ? $data['contract_end_date'] : null;
                $updates['leave_entitlement'] = $isWna && filled($data['leave_entitlement'] ?? null)
                    ? trim((string) $data['leave_entitlement'])
                    : null;
                $updates['accommodation_allowance'] = $isWna && filled($data['accommodation_allowance'] ?? null)
                    ? (float) $data['accommodation_allowance']
                    : null;
                $updates['facility_house'] = $isWna && (bool) ($data['facility_house'] ?? false);
                $updates['facility_car'] = $isWna && (bool) ($data['facility_car'] ?? false);
            }

            if (array_key_exists('salary', $data)) {
                $updates['salary'] = (float) $data['salary'];
                $updates['bank_name'] = trim((string) $data['bank_name']);
                $updates['bank_account_number'] = trim((string) $data['bank_account_number']);
            }

            if ($updates !== []) {
                $profile->update($updates);
            }

            return $profile->fresh();
        });
    }
}
