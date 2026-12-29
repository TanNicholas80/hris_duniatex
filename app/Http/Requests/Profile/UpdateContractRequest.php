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

        if ($this->user() === null || $target === null) {
            return false;
        }

        return $this->user()->can('updateSection', [$target, ProfileSection::Contract->value])
            || $this->user()->can('updateSection', [$target, ProfileSection::Payroll->value]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user') ?? $this->user();
        $rules = [];

        if ($this->user()->can('updateSection', [$target, ProfileSection::Contract->value])) {
            $rules = [
                'contract_start_date' => ['required', 'date'],
                'contract_end_date' => ['nullable', 'date', 'after_or_equal:contract_start_date'],
                'leave_entitlement' => ['nullable', 'string', 'max:100'],
                'accommodation_allowance' => ['nullable', 'numeric', 'min:0'],
                'facility_house' => ['nullable', 'boolean'],
                'facility_car' => ['nullable', 'boolean'],
            ];
        }

        if ($this->user()->can('updateSection', [$target, ProfileSection::Payroll->value])) {
            $rules['salary'] = ['required', 'numeric', 'min:0'];
            $rules['bank_name'] = ['required', 'string', 'max:100'];
            $rules['bank_account_number'] = ['required', 'string', 'max:50'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contract_start_date.required' => 'Tanggal masuk kontrak wajib diisi.',
            'contract_end_date.after_or_equal' => 'Tanggal akhir kontrak harus sama atau setelah tanggal masuk.',
            'salary.required' => 'Gaji wajib diisi.',
            'salary.numeric' => 'Gaji harus berupa angka.',
            'accommodation_allowance.numeric' => 'Nominal akomodasi tiket pesawat harus berupa angka.',
            'bank_name.required' => 'Nama bank wajib diisi.',
            'bank_account_number.required' => 'Nomor rekening wajib diisi.',
        ];
    }
}
