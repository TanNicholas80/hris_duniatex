<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request): RedirectResponse {
    if ($request->user() === null) {
        return redirect()->route('login');
    }

    return $request->user()->isAdmin()
        ? redirect()->route('admin.users.index')
        : redirect()->route('profile.edit');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // My Profile (6 Sections)
    Route::prefix('profile')->name('profile.')->group(function (): void {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::put('/identity', [ProfileController::class, 'updateIdentity'])->name('identity.update');
        Route::put('/family', [ProfileController::class, 'updateFamily'])->name('family.update');
        Route::put('/education-skills', [ProfileController::class, 'updateEducationSkills'])->name('education-skills.update');
        Route::put('/work-histories', [ProfileController::class, 'updateWorkHistories'])->name('work-histories.update');
        Route::put('/organizations', [ProfileController::class, 'updateOrganizations'])->name('organizations.update');
        Route::put('/additional', [ProfileController::class, 'updateAdditional'])->name('additional.update');
    });

    // Authorized Private Document Serving (Photo & KTP)
    Route::get('/employees/{user}/files/{type}', [EmployeeDocumentController::class, 'show'])
        ->name('employees.files.show');

    Route::middleware('admin')->name('admin.')->group(function (): void {
        Route::get('/users', fn () => response('User Management Placeholder'))->name('users.index');

        Route::prefix('master-data')->name('master-data.')->group(function (): void {
            Route::get('/{type?}', [MasterDataController::class, 'index'])->name('index');
            Route::post('/{type}', [MasterDataController::class, 'store'])->name('store');
            Route::put('/{type}/{id}', [MasterDataController::class, 'update'])->name('update');
            Route::patch('/{type}/{id}/toggle-status', [MasterDataController::class, 'toggleStatus'])->name('toggle-status');
            Route::delete('/{type}/{id}', [MasterDataController::class, 'destroy'])->name('destroy');
        });
    });
});
