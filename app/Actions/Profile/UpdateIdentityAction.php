<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\EmployeeProfile;
use App\Models\MasterNationality;
use App\Models\MasterReligion;
use App\Models\User;
use App\Services\ImageCompressionService;
use App\Services\ProfileCompletenessService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UpdateIdentityAction
{
    public function __construct(
        private readonly ImageCompressionService $imageCompressionService,
        private readonly ProfileCompletenessService $completenessService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(
        User $user,
        array $data,
        ?UploadedFile $photo = null,
        ?UploadedFile $ktpFile = null,
        ?UploadedFile $kkFile = null,
    ): EmployeeProfile {
        $newlyStoredPaths = [];
        $pathsToDeleteAfterCommit = [];

        try {
            return DB::transaction(function () use (
                $user,
                $data,
                $photo,
                $ktpFile,
                $kkFile,
                &$newlyStoredPaths,
                &$pathsToDeleteAfterCommit,
            ): EmployeeProfile {
                $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

                $religion = isset($data['religion_id']) ? MasterReligion::find($data['religion_id']) : null;
                $nationality = isset($data['nationality_id']) ? MasterNationality::find($data['nationality_id']) : null;

                $photoPath = $profile->photo_path;
                if ($photo !== null) {
                    $oldPhoto = $profile->photo_path;
                    $photoPath = $this->imageCompressionService->compressAndStore($photo, $user->id, 'photo');
                    $newlyStoredPaths[] = $photoPath;
                    if ($oldPhoto !== null && $oldPhoto !== '') {
                        $pathsToDeleteAfterCommit[] = $oldPhoto;
                    }
                }

                $ktpPath = $profile->ktp_path;
                if ($ktpFile !== null) {
                    $oldKtp = $profile->ktp_path;
                    $ktpPath = $this->imageCompressionService->compressAndStore($ktpFile, $user->id, 'ktp');
                    $newlyStoredPaths[] = $ktpPath;
                    if ($oldKtp !== null && $oldKtp !== '') {
                        $pathsToDeleteAfterCommit[] = $oldKtp;
                    }
                }

                $kkPath = $profile->kk_path;
                if ($kkFile !== null) {
                    $oldKk = $profile->kk_path;
                    $kkPath = $this->imageCompressionService->compressAndStore($kkFile, $user->id, 'kk');
                    $newlyStoredPaths[] = $kkPath;
                    if ($oldKk !== null && $oldKk !== '') {
                        $pathsToDeleteAfterCommit[] = $oldKk;
                    }
                }

                $profile->update([
                    'photo_path' => $photoPath,
                    'full_name' => trim((string) $data['full_name']),
                    'ktp_number' => trim((string) $data['ktp_number']),
                    'ktp_path' => $ktpPath,
                    'kk_number' => filled($data['kk_number'] ?? null) ? trim((string) $data['kk_number']) : null,
                    'kk_path' => $kkPath,
                    'bpjs_kesehatan_number' => filled($data['bpjs_kesehatan_number'] ?? null) ? trim((string) $data['bpjs_kesehatan_number']) : null,
                    'bpjs_ketenagakerjaan_number' => filled($data['bpjs_ketenagakerjaan_number'] ?? null) ? trim((string) $data['bpjs_ketenagakerjaan_number']) : null,
                    'birth_place' => trim((string) $data['birth_place']),
                    'birth_date' => $data['birth_date'],
                    'domicile_address' => trim((string) $data['domicile_address']),
                    'phone_number' => trim((string) $data['phone_number']),
                    'home_phone' => filled($data['home_phone'] ?? null) ? trim((string) $data['home_phone']) : null,
                    'emergency_contact_name' => trim((string) $data['emergency_contact_name']),
                    'emergency_contact_phone' => trim((string) $data['emergency_contact_phone']),
                    'emergency_contact_relation' => trim((string) $data['emergency_contact_relation']),
                    'gender_id' => (int) $data['gender_id'],
                    'religion_id' => (int) $data['religion_id'],
                    'religion_other' => ($religion?->requires_custom_text && filled($data['religion_other'] ?? null))
                        ? trim((string) $data['religion_other'])
                        : null,
                    'nationality_id' => (int) $data['nationality_id'],
                    'country_id' => ($nationality?->requires_country && filled($data['country_id'] ?? null))
                        ? (int) $data['country_id']
                        : null,
                    'ethnicity_id' => (int) $data['ethnicity_id'],
                    'child_order' => filled($data['child_order'] ?? null) ? (int) $data['child_order'] : null,
                    'marital_status_id' => (int) $data['marital_status_id'],
                    'marriage_date' => filled($data['marriage_date'] ?? null) ? $data['marriage_date'] : null,
                ]);

                if ($user->name !== $profile->full_name && filled($profile->full_name)) {
                    $user->update(['name' => $profile->full_name]);
                }

                $updated = $this->completenessService->recalculate($user);

                DB::afterCommit(static function () use ($pathsToDeleteAfterCommit): void {
                    foreach ($pathsToDeleteAfterCommit as $oldPath) {
                        Storage::disk('local')->delete($oldPath);
                    }
                });

                return $updated;
            });
        } catch (Throwable $e) {
            foreach ($newlyStoredPaths as $orphanPath) {
                Storage::disk('local')->delete($orphanPath);
            }

            throw $e;
        }
    }
}
