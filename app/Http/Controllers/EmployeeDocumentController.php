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

        if (! in_array($type, ['photo', 'ktp'], true)) {
            abort(404);
        }

        $profile = $user->profile;
        $path = $type === 'photo' ? $profile?->photo_path : $profile?->ktp_path;

        if ($path === null || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
