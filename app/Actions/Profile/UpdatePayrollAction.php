<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdatePayrollAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): EmployeeProfile
    {
        return DB::transaction(function () use ($user, $data): EmployeeProfile {
            $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

            $profile->update([
                'salary' => (float) $data['salary'],
                'bank_name' => trim((string) $data['bank_name']),
                'bank_account_number' => trim((string) $data['bank_account_number']),
            ]);

            return $profile->fresh();
        });
    }
}
