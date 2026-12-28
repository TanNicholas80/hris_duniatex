<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeDocumentController extends Controller
{
    public function show(User $user, string $type): StreamedResponse
    {
        Gate::authorize('viewDocument', $user);

        if (! in_array($type, ['photo', 'ktp', 'kk'], true)) {
            abort(404);
        }

        $user->loadMissing('profile');
        $profile = $user->profile;

        $path = match ($type) {
            'photo' => $profile?->photo_path,
            'ktp' => $profile?->ktp_path,
            'kk' => $profile?->kk_path,
        };

        if ($path === null || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="'.$type.'.jpg"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
