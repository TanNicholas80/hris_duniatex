<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\ProfileSection;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();

        return $this->user() !== null
            && $target !== null
            && $this->user()->can('updateSection', [$target, ProfileSection::Contract->value]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'contract_start_date' => ['required', 'date'],
            'contract_end_date' => ['nullable', 'date', 'after_or_equal:contract_start_date'],
            'leave_entitlement' => ['nullable', 'string', 'max:100'],
            'accommodation_allowance' => ['nullable', 'numeric', 'min:0'],
            'facility_house' => ['nullable', 'boolean'],
            'facility_car' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contract_start_date.required' => 'Tanggal masuk kontrak wajib diisi.',
            'contract_end_date.after_or_equal' => 'Tanggal akhir kontrak harus sama atau setelah tanggal masuk.',
            'accommodation_allowance.numeric' => 'Nominal akomodasi tiket pesawat harus berupa angka.',
        ];
    }
}
