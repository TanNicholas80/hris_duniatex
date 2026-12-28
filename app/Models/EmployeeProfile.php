<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeProfile extends Model
{
    protected $fillable = [
        'user_id',
        'photo_path',
        'full_name',
        'ktp_number',
        'ktp_path',
        'birth_place',
        'birth_date',
        'domicile_address',
        'phone_number',
        'home_phone',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relation',
        'gender_id',
        'religion_id',
        'religion_other',
        'nationality_id',
        'country_id',
        'ethnicity_id',
        'child_order',
        'marital_status_id',
        'marriage_date',
        'weight_kg',
        'is_smoker',
        'has_vision_impairment',
        'vision_impairment_detail',
        'has_severe_illness',
        'severe_illness_detail',
        'profile_completion_percentage',
        'is_profile_complete',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'marriage_date' => 'date',
            'child_order' => 'integer',
            'weight_kg' => 'float',
            'is_smoker' => 'boolean',
            'has_vision_impairment' => 'boolean',
            'has_severe_illness' => 'boolean',
            'profile_completion_percentage' => 'integer',
            'is_profile_complete' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<MasterGender, $this> */
    public function gender(): BelongsTo
    {
        return $this->belongsTo(MasterGender::class, 'gender_id');
    }

    /** @return BelongsTo<MasterReligion, $this> */
    public function religion(): BelongsTo
    {
        return $this->belongsTo(MasterReligion::class, 'religion_id');
    }

    /** @return BelongsTo<MasterNationality, $this> */
    public function nationality(): BelongsTo
    {
        return $this->belongsTo(MasterNationality::class, 'nationality_id');
    }

    /** @return BelongsTo<MasterCountry, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(MasterCountry::class, 'country_id');
    }

    /** @return BelongsTo<MasterEthnicity, $this> */
    public function ethnicity(): BelongsTo
    {
        return $this->belongsTo(MasterEthnicity::class, 'ethnicity_id');
    }

    /** @return BelongsTo<MasterMaritalStatus, $this> */
    public function maritalStatus(): BelongsTo
    {
        return $this->belongsTo(MasterMaritalStatus::class, 'marital_status_id');
    }

    public function religionDisplay(): ?string
    {
        if (! $this->religion) {
            return null;
        }

        if ($this->religion->requires_custom_text && filled($this->religion_other)) {
            return $this->religion->name.' ('.$this->religion_other.')';
        }

        return $this->religion->name;
    }

    public function nationalityDisplay(): ?string
    {
        if (! $this->nationality) {
            return null;
        }

        if ($this->nationality->requires_country && $this->country) {
            return $this->nationality->name.' ('.$this->country->name.')';
        }

        return $this->nationality->name;
    }
}
