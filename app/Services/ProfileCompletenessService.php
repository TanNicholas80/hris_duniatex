<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EmployeeProfile;
use App\Models\User;

class ProfileCompletenessService
{
    public function recalculate(User $user): EmployeeProfile
    {
        $profile = $user->profile()->with(['religion', 'nationality'])->firstOrCreate(['user_id' => $user->id]);

        $score = 0;

        if ($this->isIdentityComplete($profile)) {
            $score += 55;
        }

        if ($user->familyMembers()->exists()) {
            $score += 15;
        }

        if ($user->educations()->exists()) {
            $score += 15;
        }

        if ($this->isAdditionalInfoComplete($profile)) {
            $score += 15;
        }

        $profile->update([
            'profile_completion_percentage' => $score,
            'is_profile_complete' => $score === 100,
        ]);

        return $profile->fresh();
    }

    public function isIdentityComplete(EmployeeProfile $profile): bool
    {
        $requiredFields = [
            $profile->photo_path,
            $profile->full_name,
            $profile->ktp_number,
            $profile->ktp_path,
            $profile->birth_place,
            $profile->birth_date,
            $profile->domicile_address,
            $profile->phone_number,
            $profile->emergency_contact_name,
            $profile->emergency_contact_phone,
            $profile->emergency_contact_relation,
            $profile->gender_id,
            $profile->religion_id,
            $profile->nationality_id,
            $profile->ethnicity_id,
            $profile->marital_status_id,
        ];

        foreach ($requiredFields as $value) {
            if (blank($value)) {
                return false;
            }
        }

        if ($profile->religion?->requires_custom_text && blank($profile->religion_other)) {
            return false;
        }

        if ($profile->nationality?->requires_country && blank($profile->country_id)) {
            return false;
        }

        return true;
    }

    public function isAdditionalInfoComplete(EmployeeProfile $profile): bool
    {
        if ($profile->weight_kg === null
            || $profile->is_smoker === null
            || $profile->has_vision_impairment === null
            || $profile->has_severe_illness === null
            || $profile->has_traffic_accident === null
            || $profile->has_psychotest === null
            || $profile->has_psychological_treatment === null
            || $profile->has_military_training === null
            || $profile->has_manipulated_data === null
            || $profile->has_misused_funds === null
            || $profile->has_police_record === null
            || $profile->has_drug_involvement === null
            || $profile->likes_reading === null
            || ! is_array($profile->work_principles_order)
            || count($profile->work_principles_order) !== 8
        ) {
            return false;
        }

        if ($profile->has_vision_impairment && blank($profile->vision_impairment_detail)) {
            return false;
        }

        if ($profile->has_severe_illness
            && (blank($profile->severe_illness_year) || blank($profile->severe_illness_duration) || blank($profile->severe_illness_type))
        ) {
            return false;
        }

        if ($profile->has_traffic_accident
            && (blank($profile->traffic_accident_year) || blank($profile->traffic_accident_type) || blank($profile->traffic_accident_impact))
        ) {
            return false;
        }

        if ($profile->has_psychotest
            && (blank($profile->psychotest_year) || blank($profile->psychotest_location) || blank($profile->psychotest_purpose))
        ) {
            return false;
        }

        if ($profile->has_police_record && blank($profile->police_record_detail)) {
            return false;
        }

        if ($profile->has_drug_involvement && blank($profile->drug_involvement_detail)) {
            return false;
        }

        if ($profile->likes_reading && blank($profile->favorite_reading)) {
            return false;
        }

        return true;
    }
}
