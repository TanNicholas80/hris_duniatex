<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateContractRequest extends FormRequest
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
            'contract_start_date' => ['required', 'date'],
            'contract_end_date' => ['nullable', 'date', 'after_or_equal:contract_start_date'],
            'salary' => ['required', 'numeric', 'min:0'],
            'leave_entitlement' => ['nullable', 'string', 'max:100'],
            'accommodation_allowance' => ['nullable', 'numeric', 'min:0'],
            'facility_house' => ['nullable', 'boolean'],
            'facility_car' => ['nullable', 'boolean'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'regex:/^[0-9\-\s]{5,40}$/'],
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
            'salary.required' => 'Gaji wajib diisi.',
            'salary.numeric' => 'Gaji harus berupa angka.',
            'accommodation_allowance.numeric' => 'Nominal akomodasi tiket pesawat harus berupa angka.',
            'bank_name.required' => 'Nama bank wajib diisi.',
            'bank_account_number.required' => 'Nomor rekening wajib diisi.',
            'bank_account_number.regex' => 'Format nomor rekening tidak valid.',
        ];
    }
}
