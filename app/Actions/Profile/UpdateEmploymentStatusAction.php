<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateEmploymentStatusAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): EmployeeProfile
    {
        return DB::transaction(function () use ($user, $data): EmployeeProfile {
            $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

            $profile->update([
                'employee_code' => trim((string) $data['employee_code']),
                'join_date' => $data['join_date'],
                'resign_date' => filled($data['resign_date'] ?? null) ? $data['resign_date'] : null,
                'mpp_id' => (int) $data['mpp_id'],
                'job_title_id' => (int) $data['job_title_id'],
                'payroll_branch' => trim((string) $data['payroll_branch']),
                'work_location' => trim((string) $data['work_location']),
            ]);

            return $profile->fresh();
        });
    }
}
