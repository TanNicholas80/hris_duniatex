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
        ) {
            return false;
        }

        if ($profile->has_vision_impairment && blank($profile->vision_impairment_detail)) {
            return false;
        }

        if ($profile->has_severe_illness && blank($profile->severe_illness_detail)) {
            return false;
        }

        return true;
    }
}
