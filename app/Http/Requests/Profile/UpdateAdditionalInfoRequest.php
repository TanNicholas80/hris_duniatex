<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdditionalInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();

        return $this->user() !== null && $target !== null && $this->user()->can('updateProfile', $target);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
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
            'severe_illness_detail' => [
                Rule::requiredIf($this->boolean('has_severe_illness')),
                'nullable',
                'string',
                'max:1000',
            ],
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
            'vision_impairment_detail.required' => 'Keterangan gangguan penglihatan wajib diisi (mis. minus/silinder/plus).',
            'has_severe_illness.required' => 'Pilihan riwayat sakit berat wajib diisi.',
            'severe_illness_detail.required' => 'Keterangan riwayat sakit berat wajib diisi.',
        ];
    }
}
