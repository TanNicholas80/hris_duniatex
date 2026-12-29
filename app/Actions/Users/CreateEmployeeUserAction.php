<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Enums\UserRole;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use App\Models\MasterPlant;
use App\Models\User;
use App\Services\ProfileCompletenessService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateEmployeeUserAction
{
    public function __construct(
        private readonly ProfileCompletenessService $completenessService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $name = trim((string) $data['name']);
            $role = $data['role'] instanceof UserRole
                ? $data['role']
                : UserRole::from((string) $data['role']);

            $user = User::create([
                'name' => $name,
                'email' => strtolower(trim((string) $data['email'])),
                'password' => Hash::make((string) $data['password']),
                'role' => $role,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $nationalityId = (int) $data['nationality_id'];
            $nationality = MasterNationality::find($nationalityId);
            $isWna = (bool) $nationality?->requires_country;

            $mppId = (int) $data['mpp_id'];
            $mpp = MasterMpp::find($mppId);

            $payrollPlantId = (int) $data['payroll_plant_id'];
            $workPlantId = (int) $data['work_plant_id'];
            $unitPlantId = (int) $data['unit_plant_id'];
            $plants = MasterPlant::whereIn('id', array_unique([$payrollPlantId, $workPlantId, $unitPlantId]))
                ->get()
                ->keyBy('id');

            $user->profile()->create([
                'full_name' => $name,
                'ktp_number' => trim((string) $data['ktp_number']),
                'nationality_id' => $nationalityId,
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
                'unit_name' => $plants->get($unitPlantId)?->name,
                'is_blacklisted' => (bool) ($data['is_blacklisted'] ?? false),
            ]);

            $this->completenessService->recalculate($user);

            return $user->fresh('profile');
        });
    }
}
