<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\EmployeeProfile;
use App\Models\MasterMpp;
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

            $mppId = (int) $data['mpp_id'];
            $mpp = MasterMpp::find($mppId);
            $payrollPlantId = (int) $data['payroll_plant_id'];
            $workPlantId = (int) $data['work_plant_id'];
            $unitPlantId = filled($data['unit_plant_id'] ?? null) ? (int) $data['unit_plant_id'] : null;
            $plants = MasterPlant::whereIn('id', array_values(array_unique(array_filter([$payrollPlantId, $workPlantId, $unitPlantId]))))
                ->get()
                ->keyBy('id');

            $profile->update([
                'employee_code' => trim((string) $data['employee_code']),
                'join_date' => $data['join_date'],
                'resign_date' => filled($data['resign_date'] ?? null) ? $data['resign_date'] : null,
                'mpp_id' => $mppId,
                'mpp_other' => ($mpp?->requires_custom_text && filled($data['mpp_other'] ?? null))
                    ? trim((string) $data['mpp_other'])
                    : null,
                'job_title_id' => (int) $data['job_title_id'],
                'payroll_plant_id' => $payrollPlantId,
                'work_plant_id' => $workPlantId,
                'unit_plant_id' => $unitPlantId,
                'payroll_branch' => $plants->get($payrollPlantId)?->name,
                'work_location' => $plants->get($workPlantId)?->name,
                'unit_name' => $unitPlantId !== null ? $plants->get($unitPlantId)?->name : null,
                'is_blacklisted' => (bool) ($data['is_blacklisted'] ?? false),
            ]);

            return $profile->fresh();
        });
    }
}
