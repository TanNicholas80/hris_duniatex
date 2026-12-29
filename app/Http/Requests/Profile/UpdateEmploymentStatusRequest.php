<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\ProfileSection;
use App\Models\MasterMpp;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmploymentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();

        return $this->user() !== null
            && $target !== null
            && $this->user()->can('updateSection', [$target, ProfileSection::Employment->value]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user') ?? $this->user();
        $profile = $target->profile()->first();
        $profileId = $profile?->id;

        $activeOrHistorical = static fn (string $table, ?int $historicalId) => Rule::exists($table, 'id')
            ->where(static function (Builder $query) use ($historicalId): void {
                $query->where('is_active', true);
                if ($historicalId !== null) {
                    $query->orWhere('id', $historicalId);
                }
            });

        return [
            'employee_code' => [
                'required',
                'digits:9',
                Rule::unique('employee_profiles', 'employee_code')->ignore($profileId),
            ],
            'join_date' => ['required', 'date'],
            'resign_date' => ['nullable', 'date', 'after_or_equal:join_date'],
            'mpp_id' => ['required', 'integer', $activeOrHistorical('master_mpps', $profile?->mpp_id)],
            'mpp_other' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(fn (): bool => (bool) MasterMpp::find($this->input('mpp_id'))?->requires_custom_text),
            ],
            'job_title_id' => ['required', 'integer', $activeOrHistorical('master_job_titles', $profile?->job_title_id)],
            'payroll_plant_id' => ['required', 'integer', $activeOrHistorical('master_plants', $profile?->payroll_plant_id)],
            'work_plant_id' => ['required', 'integer', $activeOrHistorical('master_plants', $profile?->work_plant_id)],
            'unit_plant_id' => ['nullable', 'integer', $activeOrHistorical('master_plants', $profile?->unit_plant_id)],
            'is_blacklisted' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_code.required' => 'ID Karyawan wajib diisi.',
            'employee_code.digits' => 'ID Karyawan wajib tepat 9 digit angka.',
            'employee_code.unique' => 'ID Karyawan tersebut sudah terdaftar.',
            'join_date.required' => 'Tanggal masuk bekerja wajib diisi.',
            'resign_date.after_or_equal' => 'Tanggal berhenti bekerja harus sama atau setelah tanggal masuk.',
            'mpp_id.required' => 'MPP wajib dipilih.',
            'mpp_other.required' => 'Keterangan MPP Lain-Lain wajib diisi.',
            'job_title_id.required' => 'Jabatan wajib dipilih.',
            'payroll_plant_id.required' => 'Cabang penggajian (Plant) wajib dipilih.',
            'work_plant_id.required' => 'Lokasi kerja (Plant) wajib dipilih.',
            'unit_plant_id.exists' => 'Unit (Plant) tidak valid.',
        ];
    }
}
