<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\EmployeeProfile;
use App\Models\MasterPlant;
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

            $payrollPlantId = (int) $data['payroll_plant_id'];
            $workPlantId = (int) $data['work_plant_id'];
            $plants = MasterPlant::whereIn('id', array_unique([$payrollPlantId, $workPlantId]))
                ->get()
                ->keyBy('id');

            $profile->update([
                'employee_code' => trim((string) $data['employee_code']),
                'join_date' => $data['join_date'],
                'resign_date' => filled($data['resign_date'] ?? null) ? $data['resign_date'] : null,
                'mpp_id' => (int) $data['mpp_id'],
                'job_title_id' => (int) $data['job_title_id'],
                'payroll_plant_id' => $payrollPlantId,
                'work_plant_id' => $workPlantId,
                'payroll_branch' => $plants->get($payrollPlantId)?->name,
                'work_location' => $plants->get($workPlantId)?->name,
                'is_blacklisted' => (bool) ($data['is_blacklisted'] ?? false),
            ]);

            return $profile->fresh();
        });
    }
}
