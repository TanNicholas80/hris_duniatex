<?php

declare(strict_types=1);

namespace App\Services\Exports;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\RolePermissionMatrix;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmployeePdfExportService
{
    public function download(User $user, ?User $actor = null): Response
    {
        $user->loadMissing([
            'profile.gender',
            'profile.religion',
            'profile.nationality',
            'profile.country',
            'profile.ethnicity',
            'profile.maritalStatus',
            'profile.mpp',
            'profile.jobTitle',
            'profile.payrollPlant',
            'profile.workPlant',
            'profile.unitPlant',
            'familyMembers.gender',
            'familyMembers.educationLevel',
            'familyMembers.occupationMaster',
            'educations',
            'courses',
            'languages',
            'workHistories',
            'organizations',
        ]);

        $photoDataUri = null;
        if ($user->profile?->photo_path && Storage::disk('local')->exists($user->profile->photo_path)) {
            $binary = Storage::disk('local')->get($user->profile->photo_path);
            if ($binary !== null) {
                $photoDataUri = 'data:image/jpeg;base64,'.base64_encode($binary);
            }
        }

        $permissions = $actor !== null
            ? RolePermissionMatrix::forRole($actor->role)
            : RolePermissionMatrix::forRole(UserRole::SuperAdmin);

        $html = view('exports.employee-profile-pdf', [
            'user' => $user,
            'profile' => $user->profile,
            'photoDataUri' => $photoDataUri,
            'permissions' => $permissions,
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'biodata-'.Str::slug($user->name ?: 'karyawan').'-'.$user->id.'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
