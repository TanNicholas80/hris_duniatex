<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminEmployeeProfileController;
use App\Http\Controllers\Admin\EmployeeExportController;
use App\Http\Controllers\Admin\EmployeeImportController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\UserController;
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
        Route::put('/contract', [ProfileController::class, 'updateContract'])->name('contract.update');
        Route::put('/employment-status', [ProfileController::class, 'updateEmploymentStatus'])->name('employment-status.update');
    });

    // Authorized Private Document Serving (Photo & KTP)
    Route::get('/employees/{user}/files/{type}', [EmployeeDocumentController::class, 'show'])
        ->name('employees.files.show');

    // Admin Routes
    Route::middleware('admin')->name('admin.')->group(function (): void {
        Route::prefix('users')->name('users.')->group(function (): void {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/create', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/import', [EmployeeImportController::class, 'create'])->name('import.create');
            Route::get('/import/template', [EmployeeImportController::class, 'template'])->name('import.template');
            Route::post('/import', [EmployeeImportController::class, 'store'])->name('import.store');
            Route::get('/import/errors/{token}', [EmployeeImportController::class, 'downloadErrors'])
                ->whereUuid('token')
                ->name('import.errors');
            Route::get('/export/excel', [EmployeeExportController::class, 'excelBulk'])->name('export.excel-bulk');

            Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');

            // Admin View & Edit Employee Profile (Shared 6-Section Editor)
            Route::get('/{user}/profile', [AdminEmployeeProfileController::class, 'show'])->name('profile.show');
            Route::get('/{user}/profile/edit', [AdminEmployeeProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/{user}/profile/identity', [AdminEmployeeProfileController::class, 'updateIdentity'])->name('profile.identity.update');
            Route::put('/{user}/profile/family', [AdminEmployeeProfileController::class, 'updateFamily'])->name('profile.family.update');
            Route::put('/{user}/profile/education-skills', [AdminEmployeeProfileController::class, 'updateEducationSkills'])->name('profile.education-skills.update');
            Route::put('/{user}/profile/work-histories', [AdminEmployeeProfileController::class, 'updateWorkHistories'])->name('profile.work-histories.update');
            Route::put('/{user}/profile/organizations', [AdminEmployeeProfileController::class, 'updateOrganizations'])->name('profile.organizations.update');
            Route::put('/{user}/profile/additional', [AdminEmployeeProfileController::class, 'updateAdditional'])->name('profile.additional.update');
            Route::put('/{user}/profile/contract', [AdminEmployeeProfileController::class, 'updateContract'])->name('profile.contract.update');
            Route::put('/{user}/profile/employment-status', [AdminEmployeeProfileController::class, 'updateEmploymentStatus'])->name('profile.employment-status.update');

            // Single Employee Exports
            Route::get('/{user}/export/pdf', [EmployeeExportController::class, 'pdf'])->name('export.pdf');
            Route::get('/{user}/export/excel', [EmployeeExportController::class, 'excelSingle'])->name('export.excel');
        });

        Route::prefix('master-data')->name('master-data.')->group(function (): void {
            Route::get('/{type?}', [MasterDataController::class, 'index'])->name('index');
            Route::post('/{type}', [MasterDataController::class, 'store'])->name('store');
            Route::put('/{type}/{id}', [MasterDataController::class, 'update'])->name('update');
            Route::patch('/{type}/{id}/toggle-status', [MasterDataController::class, 'toggleStatus'])->name('toggle-status');
            Route::delete('/{type}/{id}', [MasterDataController::class, 'destroy'])->name('destroy');
        });
    });
});
