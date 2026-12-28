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
            $hasTrafficAccident = (bool) $data['has_traffic_accident'];
            $hasPsychotest = (bool) $data['has_psychotest'];
            $hasPoliceRecord = (bool) $data['has_police_record'];
            $hasDrugInvolvement = (bool) $data['has_drug_involvement'];
            $likesReading = (bool) $data['likes_reading'];

            $severeYear = $hasSevereIllness && filled($data['severe_illness_year'] ?? null)
                ? (int) $data['severe_illness_year']
                : null;
            $severeDuration = $hasSevereIllness && filled($data['severe_illness_duration'] ?? null)
                ? trim((string) $data['severe_illness_duration'])
                : null;
            $severeType = $hasSevereIllness && filled($data['severe_illness_type'] ?? null)
                ? trim((string) $data['severe_illness_type'])
                : null;

            $severeDetail = $hasSevereIllness
                ? implode(' | ', array_filter([
                    $severeYear ? "Tahun: {$severeYear}" : null,
                    $severeDuration ? "Lama: {$severeDuration}" : null,
                    $severeType ? "Jenis: {$severeType}" : null,
                ]))
                : null;

            $profile->update([
                'weight_kg' => (float) $data['weight_kg'],
                'is_smoker' => (bool) $data['is_smoker'],
                'has_vision_impairment' => $hasVision,
                'vision_impairment_detail' => ($hasVision && filled($data['vision_impairment_detail'] ?? null))
                    ? trim((string) $data['vision_impairment_detail'])
                    : null,
                'has_severe_illness' => $hasSevereIllness,
                'severe_illness_year' => $severeYear,
                'severe_illness_duration' => $severeDuration,
                'severe_illness_type' => $severeType,
                'severe_illness_detail' => $severeDetail ?: null,

                'has_traffic_accident' => $hasTrafficAccident,
                'traffic_accident_year' => ($hasTrafficAccident && filled($data['traffic_accident_year'] ?? null))
                    ? (int) $data['traffic_accident_year']
                    : null,
                'traffic_accident_type' => ($hasTrafficAccident && filled($data['traffic_accident_type'] ?? null))
                    ? trim((string) $data['traffic_accident_type'])
                    : null,
                'traffic_accident_impact' => ($hasTrafficAccident && filled($data['traffic_accident_impact'] ?? null))
                    ? trim((string) $data['traffic_accident_impact'])
                    : null,

                'has_psychotest' => $hasPsychotest,
                'psychotest_year' => ($hasPsychotest && filled($data['psychotest_year'] ?? null))
                    ? (int) $data['psychotest_year']
                    : null,
                'psychotest_location' => ($hasPsychotest && filled($data['psychotest_location'] ?? null))
                    ? trim((string) $data['psychotest_location'])
                    : null,
                'psychotest_purpose' => ($hasPsychotest && filled($data['psychotest_purpose'] ?? null))
                    ? trim((string) $data['psychotest_purpose'])
                    : null,

                'has_psychological_treatment' => (bool) $data['has_psychological_treatment'],
                'has_military_training' => (bool) $data['has_military_training'],
                'has_manipulated_data' => (bool) $data['has_manipulated_data'],
                'has_misused_funds' => (bool) $data['has_misused_funds'],

                'has_police_record' => $hasPoliceRecord,
                'police_record_detail' => ($hasPoliceRecord && filled($data['police_record_detail'] ?? null))
                    ? trim((string) $data['police_record_detail'])
                    : null,

                'has_drug_involvement' => $hasDrugInvolvement,
                'drug_involvement_detail' => ($hasDrugInvolvement && filled($data['drug_involvement_detail'] ?? null))
                    ? trim((string) $data['drug_involvement_detail'])
                    : null,

                'likes_reading' => $likesReading,
                'favorite_reading' => ($likesReading && filled($data['favorite_reading'] ?? null))
                    ? trim((string) $data['favorite_reading'])
                    : null,

                'work_principles_order' => array_values(array_map('strval', $data['work_principles_order'])),
            ]);

            return $this->completenessService->recalculate($user);
        });
    }
}
