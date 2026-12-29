<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeProfile extends Model
{
    /** @var array<int, string> */
    public const array DEFAULT_WORK_PRINCIPLES = [
        'Keahlian',
        'Kedisiplinan',
        'Kejujuran',
        'Tanggung Jawab',
        'Religiusitas',
        'Sopan Santun',
        'Komunikasi',
        'Kerja Sama',
    ];

    protected $fillable = [
        'user_id',
        'photo_path',
        'full_name',
        'ktp_number',
        'ktp_path',
        'kk_number',
        'kk_path',
        'bpjs_kesehatan_number',
        'bpjs_ketenagakerjaan_number',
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
        'severe_illness_year',
        'severe_illness_duration',
        'severe_illness_type',
        'severe_illness_detail',
        'has_traffic_accident',
        'traffic_accident_year',
        'traffic_accident_type',
        'traffic_accident_impact',
        'has_psychotest',
        'psychotest_year',
        'psychotest_location',
        'psychotest_purpose',
        'has_psychological_treatment',
        'has_military_training',
        'has_manipulated_data',
        'has_misused_funds',
        'has_police_record',
        'police_record_detail',
        'has_drug_involvement',
        'drug_involvement_detail',
        'likes_reading',
        'favorite_reading',
        'work_principles_order',
        'contract_start_date',
        'contract_end_date',
        'salary',
        'leave_entitlement',
        'accommodation_allowance',
        'facility_house',
        'facility_car',
        'bank_name',
        'bank_account_number',
        'employee_code',
        'join_date',
        'resign_date',
        'mpp_id',
        'mpp_other',
        'job_title_id',
        'payroll_plant_id',
        'work_plant_id',
        'unit_plant_id',
        'payroll_branch',
        'work_location',
        'unit_name',
        'is_blacklisted',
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
            'severe_illness_year' => 'integer',
            'has_traffic_accident' => 'boolean',
            'traffic_accident_year' => 'integer',
            'has_psychotest' => 'boolean',
            'psychotest_year' => 'integer',
            'has_psychological_treatment' => 'boolean',
            'has_military_training' => 'boolean',
            'has_manipulated_data' => 'boolean',
            'has_misused_funds' => 'boolean',
            'has_police_record' => 'boolean',
            'has_drug_involvement' => 'boolean',
            'likes_reading' => 'boolean',
            'work_principles_order' => 'array',
            'contract_start_date' => 'date',
            'contract_end_date' => 'date',
            'salary' => 'float',
            'accommodation_allowance' => 'float',
            'facility_house' => 'boolean',
            'facility_car' => 'boolean',
            'join_date' => 'date',
            'resign_date' => 'date',
            'is_blacklisted' => 'boolean',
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

    /** @return BelongsTo<MasterMpp, $this> */
    public function mpp(): BelongsTo
    {
        return $this->belongsTo(MasterMpp::class, 'mpp_id');
    }

    /** @return BelongsTo<MasterJobTitle, $this> */
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(MasterJobTitle::class, 'job_title_id');
    }

    /** @return BelongsTo<MasterPlant, $this> */
    public function payrollPlant(): BelongsTo
    {
        return $this->belongsTo(MasterPlant::class, 'payroll_plant_id');
    }

    /** @return BelongsTo<MasterPlant, $this> */
    public function workPlant(): BelongsTo
    {
        return $this->belongsTo(MasterPlant::class, 'work_plant_id');
    }

    /** @return BelongsTo<MasterPlant, $this> */
    public function unitPlant(): BelongsTo
    {
        return $this->belongsTo(MasterPlant::class, 'unit_plant_id');
    }

    public function mppDisplay(): ?string
    {
        if (! $this->mpp) {
            return null;
        }

        if ($this->mpp->requires_custom_text && filled($this->mpp_other)) {
            return $this->mpp->name.' ('.$this->mpp_other.')';
        }

        return $this->mpp->name;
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

    public function severeIllnessDisplay(): string
    {
        if ($this->has_severe_illness === null) {
            return '—';
        }

        if (! $this->has_severe_illness) {
            return 'Tidak';
        }

        $parts = array_filter([
            $this->severe_illness_year ? 'Tahun: '.$this->severe_illness_year : null,
            filled($this->severe_illness_duration) ? 'Lama: '.$this->severe_illness_duration : null,
            filled($this->severe_illness_type) ? 'Jenis: '.$this->severe_illness_type : null,
        ]);

        if ($parts !== []) {
            return 'Pernah ('.implode(', ', $parts).')';
        }

        return filled($this->severe_illness_detail)
            ? 'Pernah ('.$this->severe_illness_detail.')'
            : 'Pernah';
    }

    public function trafficAccidentDisplay(): string
    {
        if ($this->has_traffic_accident === null) {
            return '—';
        }

        if (! $this->has_traffic_accident) {
            return 'Tidak';
        }

        $parts = array_filter([
            $this->traffic_accident_year ? 'Tahun: '.$this->traffic_accident_year : null,
            filled($this->traffic_accident_type) ? 'Kecelakaan: '.$this->traffic_accident_type : null,
            filled($this->traffic_accident_impact) ? 'Akibat: '.$this->traffic_accident_impact : null,
        ]);

        return $parts !== [] ? 'Pernah ('.implode(', ', $parts).')' : 'Pernah';
    }

    public function psychotestDisplay(): string
    {
        if ($this->has_psychotest === null) {
            return '—';
        }

        if (! $this->has_psychotest) {
            return 'Tidak';
        }

        $parts = array_filter([
            $this->psychotest_year ? 'Tahun: '.$this->psychotest_year : null,
            filled($this->psychotest_location) ? 'Dimana: '.$this->psychotest_location : null,
            filled($this->psychotest_purpose) ? 'Keperluan: '.$this->psychotest_purpose : null,
        ]);

        return $parts !== [] ? 'Pernah ('.implode(', ', $parts).')' : 'Pernah';
    }

    public function workPrinciplesDisplay(): string
    {
        $order = $this->work_principles_order;
        if (! is_array($order) || $order === []) {
            return '—';
        }

        $numbered = [];
        foreach (array_values($order) as $index => $principle) {
            $numbered[] = ($index + 1).'. '.$principle;
        }

        return implode(' | ', $numbered);
    }
}
