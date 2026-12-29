<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\ProfileSection;
use App\Models\MasterNationality;
use App\Models\MasterReligion;
use App\Models\User;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class UpdateIdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();
        $actor = $this->user();

        if ($actor === null || $target === null || ! $actor->can('updateSection', [$target, ProfileSection::Identity->value])) {
            return false;
        }

        $hasUpload = $this->hasFile('photo') || $this->hasFile('ktp_file') || $this->hasFile('kk_file');
        if ($hasUpload && ! $actor->can('uploadIdentityDocuments', $target)) {
            return false;
        }

        return true;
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

        $religion = $this->filled('religion_id') ? MasterReligion::find($this->integer('religion_id')) : null;
        $nationality = $this->filled('nationality_id') ? MasterNationality::find($this->integer('nationality_id')) : null;
        $isWna = (bool) $nationality?->requires_country;

        $activeOrHistorical = static fn (string $table, ?int $historicalId) => Rule::exists($table, 'id')
            ->where(static function (Builder $query) use ($historicalId): void {
                $query->where('is_active', true);
                if ($historicalId !== null) {
                    $query->orWhere('id', $historicalId);
                }
            });

        $validBinaryImage = static function (string $attribute, mixed $value, Closure $fail): void {
            if (! $value instanceof UploadedFile || ! $value->isValid()) {
                return;
            }

            $info = @getimagesize($value->getRealPath());
            if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                $fail('File yang diunggah bukan gambar valid (JPG, PNG, atau WEBP).');

                return;
            }

            $width = (int) ($info[0] ?? 0);
            $height = (int) ($info[1] ?? 0);
            if ($width <= 0 || $height <= 0 || $width > 8000 || $height > 8000 || ($width * $height) > 40_000_000) {
                $fail('Resolusi gambar terlalu besar (maksimal 8000×8000 piksel / 40MP).');
            }
        };

        return [
            'photo' => ['nullable', 'file', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'mimes:jpg,jpeg,png,webp', 'max:10240', $validBinaryImage],
            'full_name' => ['required', 'string', 'max:255', 'regex:/^[^\r\n]+$/'],
            'ktp_number' => $isWna
                ? ['required', 'string', 'max:50', Rule::unique('employee_profiles', 'ktp_number')->ignore($profileId)]
                : ['required', 'digits:16', Rule::unique('employee_profiles', 'ktp_number')->ignore($profileId)],
            'ktp_file' => ['nullable', 'file', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'mimes:jpg,jpeg,png,webp', 'max:10240', $validBinaryImage],
            'kk_number' => ['nullable', 'digits:16'],
            'kk_file' => ['nullable', 'file', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'mimes:jpg,jpeg,png,webp', 'max:10240', $validBinaryImage],
            'bpjs_kesehatan_number' => ['nullable', 'string', 'regex:/^[0-9]{8,20}$/'],
            'bpjs_ketenagakerjaan_number' => ['nullable', 'string', 'regex:/^[0-9]{8,20}$/'],
            'birth_place' => ['required', 'string', 'max:120'],
            'birth_date' => ['required', 'date', 'before:today'],
            'domicile_address' => ['required', 'string', 'max:1000'],
            'phone_number' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'home_phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'emergency_contact_name' => ['required', 'string', 'max:255'],
            'emergency_contact_phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'emergency_contact_relation' => ['required', 'string', 'max:100'],
            'gender_id' => ['required', 'integer', $activeOrHistorical('master_genders', $profile?->gender_id)],
            'religion_id' => ['required', 'integer', $activeOrHistorical('master_religions', $profile?->religion_id)],
            'religion_other' => [
                Rule::requiredIf((bool) $religion?->requires_custom_text),
                'nullable',
                'string',
                'max:100',
            ],
            'nationality_id' => ['required', 'integer', $activeOrHistorical('master_nationalities', $profile?->nationality_id)],
            'country_id' => [
                Rule::requiredIf((bool) $nationality?->requires_country),
                'nullable',
                'integer',
                $activeOrHistorical('master_countries', $profile?->country_id),
            ],
            'ethnicity_id' => ['required', 'integer', $activeOrHistorical('master_ethnicities', $profile?->ethnicity_id)],
            'child_order' => ['nullable', 'integer', 'min:1', 'max:30'],
            'marital_status_id' => ['required', 'integer', $activeOrHistorical('master_marital_statuses', $profile?->marital_status_id)],
            'marriage_date' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.image' => 'Foto harus berupa file gambar (JPG, PNG, atau WEBP).',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran file foto maksimal 10MB sebelum dikompresi.',
            'ktp_file.image' => 'Scan KTP harus berupa file gambar (JPG, PNG, atau WEBP).',
            'ktp_file.mimes' => 'Format scan KTP harus JPG, JPEG, PNG, atau WEBP.',
            'ktp_file.max' => 'Ukuran file scan KTP maksimal 10MB sebelum dikompresi.',
            'ktp_number.required' => 'Nomor KTP / Identitas wajib diisi.',
            'ktp_number.digits' => 'Nomor KTP harus tepat 16 digit angka untuk WNI.',
            'ktp_number.max' => 'Nomor Identitas WNA maksimal 50 karakter.',
            'ktp_number.unique' => 'Nomor KTP / Identitas tersebut sudah terdaftar pada karyawan lain.',
            'kk_file.image' => 'Scan KK harus berupa file gambar (JPG, PNG, atau WEBP).',
            'kk_file.mimes' => 'Format scan KK harus JPG, JPEG, PNG, atau WEBP.',
            'kk_file.max' => 'Ukuran file scan KK maksimal 10MB sebelum dikompresi.',
            'kk_number.digits' => 'Nomor KK harus tepat 16 digit angka.',
            'bpjs_kesehatan_number.regex' => 'Nomor BPJS Kesehatan harus berupa 8–20 digit angka.',
            'bpjs_ketenagakerjaan_number.regex' => 'Nomor BPJS Tenaga Kerja harus berupa 8–20 digit angka.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'full_name.regex' => 'Nama lengkap tidak boleh mengandung karakter baris baru.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'domicile_address.required' => 'Alamat domisili wajib diisi.',
            'phone_number.required' => 'No HP wajib diisi.',
            'phone_number.regex' => 'Format No HP tidak valid.',
            'home_phone.regex' => 'Format Telp Rumah tidak valid.',
            'emergency_contact_name.required' => 'Nama kontak darurat wajib diisi.',
            'emergency_contact_phone.required' => 'Telepon kontak darurat wajib diisi.',
            'emergency_contact_relation.required' => 'Hubungan kontak darurat wajib diisi.',
            'gender_id.required' => 'Jenis kelamin wajib dipilih.',
            'religion_id.required' => 'Agama wajib dipilih.',
            'religion_other.required' => 'Keterangan agama lainnya wajib diisi.',
            'nationality_id.required' => 'Kewarganegaraan wajib dipilih.',
            'country_id.required' => 'Negara asal wajib dipilih untuk WNA.',
            'ethnicity_id.required' => 'Suku bangsa wajib dipilih.',
            'marital_status_id.required' => 'Status pernikahan wajib dipilih.',
        ];
    }
}
