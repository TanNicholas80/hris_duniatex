<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\EmployeeProfile;
use App\Models\User;
use App\Services\ProfileCompletenessService;
use Illuminate\Support\Facades\DB;

class UpdateAdditionalInfoAction
{
    public function __construct(
        private readonly ProfileCompletenessService $completenessService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): EmployeeProfile
    {
        return DB::transaction(function () use ($user, $data): EmployeeProfile {
            $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

            $hasVision = (bool) $data['has_vision_impairment'];
            $hasSevereIllness = (bool) $data['has_severe_illness'];

            $profile->update([
                'weight_kg' => (float) $data['weight_kg'],
                'is_smoker' => (bool) $data['is_smoker'],
                'has_vision_impairment' => $hasVision,
                'vision_impairment_detail' => ($hasVision && filled($data['vision_impairment_detail'] ?? null))
                    ? trim((string) $data['vision_impairment_detail'])
                    : null,
                'has_severe_illness' => $hasSevereIllness,
                'severe_illness_detail' => ($hasSevereIllness && filled($data['severe_illness_detail'] ?? null))
                    ? trim((string) $data['severe_illness_detail'])
                    : null,
            ]);

            return $this->completenessService->recalculate($user);
        });
    }
}
