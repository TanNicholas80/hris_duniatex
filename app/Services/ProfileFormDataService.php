<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Enums\EducationLevel;
use App\Enums\FamilyMaritalStatus;
use App\Enums\LanguageProficiency;
use App\Models\MasterCountry;
use App\Models\MasterEducationLevel;
use App\Models\MasterEthnicity;
use App\Models\MasterGender;
use App\Models\MasterJobTitle;
use App\Models\MasterMaritalStatus;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use App\Models\MasterOccupation;
use App\Models\MasterPlant;
use App\Models\MasterReligion;
use App\Models\User;
use App\Support\RolePermissionMatrix;

class ProfileFormDataService
{
    /**
     * @return array<string, mixed>
     */
    public function prepareForEditor(User $targetUser, ?User $actor = null): array
    {
        $actor ??= $targetUser;
        $targetUser->loadMissing([
            'profile.gender',
            'profile.religion',
            'profile.nationality',
            'profile.country',
            'profile.ethnicity',
            'profile.maritalStatus',
            'profile.mpp',
            'profile.jobTitle',
            'profile.payrollPlant',
            'profile.workPlant',
            'profile.unitPlant',
            'familyMembers.gender',
            'familyMembers.educationLevel',
            'familyMembers.occupationMaster',
            'educations',
            'courses',
            'languages',
            'workHistories',
            'organizations',
        ]);

        $profile = $targetUser->profile;
        $familyGenderIds = $targetUser->familyMembers->pluck('gender_id')->filter()->unique()->all();
        $familyEducationIds = $targetUser->familyMembers->pluck('education_level_id')->filter()->unique()->all();
        $familyOccupationIds = $targetUser->familyMembers->pluck('occupation_id')->filter()->unique()->all();

        $genders = MasterGender::query()
            ->where(function ($q) use ($profile, $familyGenderIds): void {
                $q->where('is_active', true);
                $ids = array_filter(array_merge([$profile?->gender_id], $familyGenderIds));
                if ($ids !== []) {
                    $q->orWhereIn('id', $ids);
                }
            })
            ->ordered()
            ->get();

        $educationLevels = MasterEducationLevel::query()
            ->where(function ($q) use ($familyEducationIds): void {
                $q->where('is_active', true);
                if ($familyEducationIds !== []) {
                    $q->orWhereIn('id', $familyEducationIds);
                }
            })
            ->ordered()
            ->get();

        $occupations = MasterOccupation::query()
            ->where(function ($q) use ($familyOccupationIds): void {
                $q->where('is_active', true);
                if ($familyOccupationIds !== []) {
                    $q->orWhereIn('id', $familyOccupationIds);
                }
            })
            ->ordered()
            ->get();

        $plantIds = array_values(array_filter([$profile?->payroll_plant_id, $profile?->work_plant_id, $profile?->unit_plant_id]));
        $plants = MasterPlant::query()
            ->where(function ($q) use ($plantIds): void {
                $q->where('is_active', true);
                if ($plantIds !== []) {
                    $q->orWhereIn('id', $plantIds);
                }
            })
            ->ordered()
            ->get();

        return [
            'targetUser' => $targetUser,
            'profile' => $profile,
            'masters' => [
                'genders' => $genders,
                'religions' => MasterReligion::forSelection($profile?->religion_id)->get(),
                'nationalities' => MasterNationality::forSelection($profile?->nationality_id)->get(),
                'countries' => MasterCountry::forSelection($profile?->country_id)->get(),
                'ethnicities' => MasterEthnicity::forSelection($profile?->ethnicity_id)->get(),
                'maritalStatuses' => MasterMaritalStatus::forSelection($profile?->marital_status_id)->get(),
                'educationLevels' => $educationLevels,
                'occupations' => $occupations,
                'mpps' => MasterMpp::forSelection($profile?->mpp_id)->get(),
                'jobTitles' => MasterJobTitle::forSelection($profile?->job_title_id)->get(),
                'plants' => $plants,
            ],
            'enums' => [
                'familyMaritalStatuses' => FamilyMaritalStatus::cases(),
                'educationLevels' => EducationLevel::cases(),
                'certificateStatuses' => CertificateStatus::cases(),
                'languageProficiencies' => LanguageProficiency::cases(),
            ],
            'permissions' => RolePermissionMatrix::forRole($actor->role),
            'readableSections' => RolePermissionMatrix::readableSectionKeys($actor->role),
        ];
    }
}
