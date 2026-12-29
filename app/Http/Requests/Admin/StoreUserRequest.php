<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('email')) {
            $merged['email'] = Str::lower(trim((string) $this->input('email')));
        }

        foreach (['ktp_number', 'employee_code', 'bank_account_number'] as $field) {
            if ($this->has($field)) {
                $merged[$field] = trim((string) $this->input($field));
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isWna = (bool) MasterNationality::find($this->input('nationality_id'))?->requires_country;
        $activeIn = static fn (string $table) => Rule::exists($table, 'id')->where('is_active', true);

        return [
            // Akun Login
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', Password::min(8), 'confirmed'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['nullable', 'boolean'],

            // Identitas Dasar (Sheet Upload Data HR)
            'ktp_number' => $isWna
                ? ['required', 'string', 'max:50', Rule::unique('employee_profiles', 'ktp_number')]
                : ['required', 'digits:16', Rule::unique('employee_profiles', 'ktp_number')],
            'employee_code' => ['required', 'digits:9', Rule::unique('employee_profiles', 'employee_code')],
            'name' => ['required', 'string', 'max:255', 'regex:/^[^\r\n]+$/'],
            'nationality_id' => ['required', 'integer', $activeIn('master_nationalities')],

            // Kontrak Kerja (WNI / WNA)
            'contract_start_date' => ['required', 'date'],
            'contract_end_date' => ['nullable', 'date', 'after_or_equal:contract_start_date'],
            'salary' => ['required', 'numeric', 'min:0'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:50'],
            'leave_entitlement' => [$isWna ? 'required' : 'nullable', 'string', 'max:100'],
            'accommodation_allowance' => [$isWna ? 'required' : 'nullable', 'numeric', 'min:0'],
            'facility_house' => ['nullable', 'boolean'],
            'facility_car' => ['nullable', 'boolean'],

            // Status Karyawan
            'join_date' => ['required', 'date'],
            'resign_date' => ['nullable', 'date', 'after_or_equal:join_date'],
            'mpp_id' => ['required', 'integer', $activeIn('master_mpps')],
            'mpp_other' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(fn (): bool => (bool) MasterMpp::find($this->input('mpp_id'))?->requires_custom_text),
            ],
            'job_title_id' => ['required', 'integer', $activeIn('master_job_titles')],
            'payroll_plant_id' => ['required', 'integer', $activeIn('master_plants')],
            'work_plant_id' => ['required', 'integer', $activeIn('master_plants')],
            'unit_plant_id' => ['required', 'integer', $activeIn('master_plants')],
            'is_blacklisted' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.required' => 'Password awal wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'role.required' => 'Role wajib dipilih.',
            'ktp_number.required' => 'No KTP / Identitas wajib diisi.',
            'ktp_number.digits' => 'No KTP wajib tepat 16 digit angka untuk WNI.',
            'ktp_number.max' => 'No KTP / Identitas WNA maksimal 50 karakter.',
            'ktp_number.unique' => 'No KTP / Identitas tersebut sudah terdaftar (tidak boleh kembar).',
            'employee_code.required' => 'ID Karyawan wajib diisi.',
            'employee_code.digits' => 'ID Karyawan wajib tepat 9 digit angka.',
            'employee_code.unique' => 'ID Karyawan tersebut sudah terdaftar (tidak boleh kembar).',
            'name.required' => 'Nama karyawan wajib diisi.',
            'name.regex' => 'Nama karyawan tidak boleh mengandung karakter baris baru.',
            'nationality_id.required' => 'Kewarganegaraan wajib dipilih.',
            'contract_start_date.required' => 'Tanggal mulai kontrak wajib diisi.',
            'contract_end_date.after_or_equal' => 'Tanggal akhir kontrak tidak boleh sebelum tanggal mulai.',
            'salary.required' => 'Gaji wajib diisi.',
            'salary.numeric' => 'Gaji harus berupa angka.',
            'bank_name.required' => 'Nama bank wajib diisi.',
            'bank_account_number.required' => 'Nomor rekening wajib diisi.',
            'bank_account_number.regex' => 'Nomor rekening harus berupa angka.',
            'leave_entitlement.required' => 'Cuti wajib diisi untuk karyawan WNA.',
            'accommodation_allowance.required' => 'Akomodasi wajib diisi untuk karyawan WNA.',
            'accommodation_allowance.numeric' => 'Nominal akomodasi harus berupa angka.',
            'join_date.required' => 'Tanggal masuk bekerja wajib diisi.',
            'resign_date.after_or_equal' => 'Tanggal berhenti bekerja tidak boleh sebelum tanggal masuk bekerja.',
            'mpp_id.required' => 'MPP wajib dipilih.',
            'mpp_other.required' => 'Keterangan MPP Lain-Lain wajib diisi.',
            'job_title_id.required' => 'Jabatan wajib dipilih.',
            'payroll_plant_id.required' => 'Cabang penggajian wajib dipilih.',
            'work_plant_id.required' => 'Lokasi kerja wajib dipilih.',
            'unit_plant_id.required' => 'Unit wajib dipilih.',
        ];
    }
}
