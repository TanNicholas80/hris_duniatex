<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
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

    // Placeholder routes — wired to full controllers in Tasks 5, 6, 7
    Route::get('/profile', fn () => response('My Profile Placeholder'))->name('profile.edit');

    Route::middleware('admin')->name('admin.')->group(function (): void {
        Route::get('/users', fn () => response('User Management Placeholder'))->name('users.index');
        Route::get('/master-data/{type?}', fn () => response('Master Data Placeholder'))->name('master-data.index');
    });
});
