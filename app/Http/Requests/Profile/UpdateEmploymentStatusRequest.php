<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\ProfileSection;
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
        $profile = $target->profile;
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
            'job_title_id' => ['required', 'integer', $activeOrHistorical('master_job_titles', $profile?->job_title_id)],
            'payroll_plant_id' => ['required', 'integer', $activeOrHistorical('master_plants', $profile?->payroll_plant_id)],
            'work_plant_id' => ['required', 'integer', $activeOrHistorical('master_plants', $profile?->work_plant_id)],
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
            'job_title_id.required' => 'Jabatan wajib dipilih.',
            'payroll_plant_id.required' => 'Cabang penggajian (Plant) wajib dipilih.',
            'work_plant_id.required' => 'Lokasi kerja (Plant) wajib dipilih.',
        ];
    }
}
