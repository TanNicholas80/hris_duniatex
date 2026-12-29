<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\ProfileSection;
use App\Models\EmployeeProfile;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdditionalInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();

        return $this->user() !== null
            && $target !== null
            && $this->user()->can('updateSection', [$target, ProfileSection::Additional->value]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $maxYear = (int) date('Y') + 1;

        return [
            'weight_kg' => ['required', 'numeric', 'min:20', 'max:300'],
            'is_smoker' => ['required', 'boolean'],
            'has_vision_impairment' => ['required', 'boolean'],
            'vision_impairment_detail' => [
                Rule::requiredIf($this->boolean('has_vision_impairment')),
                'nullable',
                'string',
                'max:255',
            ],
            'has_severe_illness' => ['required', 'boolean'],
            'severe_illness_year' => [
                Rule::requiredIf($this->boolean('has_severe_illness')),
                'nullable',
                'integer',
                'min:1950',
                "max:{$maxYear}",
            ],
            'severe_illness_duration' => [
                Rule::requiredIf($this->boolean('has_severe_illness')),
                'nullable',
                'string',
                'max:100',
            ],
            'severe_illness_type' => [
                Rule::requiredIf($this->boolean('has_severe_illness')),
                'nullable',
                'string',
                'max:255',
            ],
            'severe_illness_detail' => ['nullable', 'string', 'max:1000'],

            'has_traffic_accident' => ['required', 'boolean'],
            'traffic_accident_year' => [
                Rule::requiredIf($this->boolean('has_traffic_accident')),
                'nullable',
                'integer',
                'min:1950',
                "max:{$maxYear}",
            ],
            'traffic_accident_type' => [
                Rule::requiredIf($this->boolean('has_traffic_accident')),
                'nullable',
                'string',
                'max:255',
            ],
            'traffic_accident_impact' => [
                Rule::requiredIf($this->boolean('has_traffic_accident')),
                'nullable',
                'string',
                'max:255',
            ],

            'has_psychotest' => ['required', 'boolean'],
            'psychotest_year' => [
                Rule::requiredIf($this->boolean('has_psychotest')),
                'nullable',
                'integer',
                'min:1950',
                "max:{$maxYear}",
            ],
            'psychotest_location' => [
                Rule::requiredIf($this->boolean('has_psychotest')),
                'nullable',
                'string',
                'max:255',
            ],
            'psychotest_purpose' => [
                Rule::requiredIf($this->boolean('has_psychotest')),
                'nullable',
                'string',
                'max:255',
            ],

            'has_psychological_treatment' => ['required', 'boolean'],
            'has_military_training' => ['required', 'boolean'],
            'has_manipulated_data' => ['required', 'boolean'],
            'has_misused_funds' => ['required', 'boolean'],

            'has_police_record' => ['required', 'boolean'],
            'police_record_detail' => [
                Rule::requiredIf($this->boolean('has_police_record')),
                'nullable',
                'string',
                'max:500',
            ],

            'has_drug_involvement' => ['required', 'boolean'],
            'drug_involvement_detail' => [
                Rule::requiredIf($this->boolean('has_drug_involvement')),
                'nullable',
                'string',
                'max:500',
            ],

            'likes_reading' => ['required', 'boolean'],
            'favorite_reading' => [
                Rule::requiredIf($this->boolean('likes_reading')),
                'nullable',
                'string',
                'max:500',
            ],

            'work_principles_order' => [
                'required',
                'array',
                'size:8',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_array($value)) {
                        return;
                    }

                    $expected = EmployeeProfile::DEFAULT_WORK_PRINCIPLES;
                    sort($expected);
                    $actual = array_values(array_map('strval', $value));
                    sort($actual);

                    if ($actual !== $expected) {
                        $fail('Urutan prinsip dasar bekerja harus memuat tepat ke-8 poin prinsip.');
                    }
                },
            ],
            'work_principles_order.*' => ['required', 'string', Rule::in(EmployeeProfile::DEFAULT_WORK_PRINCIPLES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'weight_kg.required' => 'Berat badan wajib diisi.',
            'weight_kg.numeric' => 'Berat badan harus berupa angka.',
            'is_smoker.required' => 'Pilihan kebiasaan merokok wajib diisi.',
            'has_vision_impairment.required' => 'Pilihan gangguan penglihatan wajib diisi.',
            'vision_impairment_detail.required' => 'Keterangan gangguan penglihatan wajib diisi (Minus/Plus/Silinder/Lainnya).',
            'has_severe_illness.required' => 'Pilihan riwayat sakit berat wajib diisi.',
            'severe_illness_year.required' => 'Tahun sakit berat wajib diisi.',
            'severe_illness_duration.required' => 'Lama sakit berat wajib diisi.',
            'severe_illness_type.required' => 'Jenis sakit berat wajib diisi.',
            'has_traffic_accident.required' => 'Pilihan riwayat kecelakaan wajib diisi.',
            'traffic_accident_year.required' => 'Tahun kecelakaan wajib diisi.',
            'traffic_accident_type.required' => 'Jenis kecelakaan wajib diisi.',
            'traffic_accident_impact.required' => 'Akibat kecelakaan wajib diisi.',
            'has_psychotest.required' => 'Pilihan riwayat psikotest wajib diisi.',
            'psychotest_year.required' => 'Tahun psikotest wajib diisi.',
            'psychotest_location.required' => 'Lokasi psikotest wajib diisi.',
            'psychotest_purpose.required' => 'Keperluan psikotest wajib diisi.',
            'has_psychological_treatment.required' => 'Pilihan perawatan psikologi wajib diisi.',
            'has_military_training.required' => 'Pilihan pelatihan militer/menwa wajib diisi.',
            'has_manipulated_data.required' => 'Pilihan manipulasi data wajib diisi.',
            'has_misused_funds.required' => 'Pilihan penggunaan uang perusahaan/pelanggan wajib diisi.',
            'has_police_record.required' => 'Pilihan berurusan dengan polisi wajib diisi.',
            'police_record_detail.required' => 'Keterangan berurusan dengan polisi wajib diisi.',
            'has_drug_involvement.required' => 'Pilihan keterlibatan obat-obatan terlarang wajib diisi.',
            'drug_involvement_detail.required' => 'Keterangan keterlibatan obat-obatan terlarang wajib diisi.',
            'likes_reading.required' => 'Pilihan hobi membaca wajib diisi.',
            'favorite_reading.required' => 'Bacaan yang disukai wajib diisi.',
            'work_principles_order.required' => 'Urutan prinsip dasar bekerja wajib diisi.',
            'work_principles_order.size' => 'Urutan prinsip dasar bekerja harus memuat ke-8 prinsip.',
        ];
    }
}
