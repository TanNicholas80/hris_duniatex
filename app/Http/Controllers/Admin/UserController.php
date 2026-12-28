<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Users\DeleteUserAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Queries\UserFilterQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserFilterQuery $filterQuery,
    ) {}

    public function index(Request $request): View
    {
        $users = $this->filterQuery->apply($request)->paginate(15)->withQueryString();
        $kpis = $this->filterQuery->kpis();

        return view('admin.users.index', [
            'users' => $users,
            'kpis' => $kpis,
            'filters' => [
                'q' => $request->string('q')->toString(),
                'role' => $request->string('role')->toString(),
                'status' => $request->string('status')->toString(),
                'completeness' => $request->string('completeness')->toString(),
            ],
            'roles' => UserRole::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        User::create([
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'password' => Hash::make((string) $validated['password']),
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun user baru berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'targetUser' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();
        $nextRole = UserRole::from((string) $validated['role']);
        $nextActive = $request->boolean('is_active');

        // Self-demote / self-deactivate protection
        if ($actor->id === $user->id && ($nextRole !== UserRole::Admin || ! $nextActive)) {
            return back()
                ->withInput()
                ->with('error', 'Anda tidak dapat menonaktifkan atau mencabut role Admin pada akun Anda sendiri.');
        }

        // Last active admin protection
        if ($user->isAdmin() && $user->is_active && ($nextRole !== UserRole::Admin || ! $nextActive)) {
            $activeAdmins = User::where('role', UserRole::Admin)->where('is_active', true)->count();
            if ($activeAdmins <= 1) {
                return back()
                    ->withInput()
                    ->with('error', 'Tidak dapat menonaktifkan atau mengubah role satu-satunya Admin aktif.');
            }
        }

        $payload = [
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'role' => $nextRole,
            'is_active' => $nextActive,
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = Hash::make((string) $validated['password']);
        }

        $user->update($payload);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data akun user berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        if ($user->isAdmin() && $user->is_active) {
            $activeAdmins = User::where('role', UserRole::Admin)->where('is_active', true)->count();
            if ($activeAdmins <= 1) {
                return back()->with('error', 'Tidak dapat menonaktifkan satu-satunya Admin aktif.');
            }
        }

        $user->update(['is_active' => ! $user->is_active]);
        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->name} berhasil {$statusLabel}.");
    }

    public function destroy(Request $request, User $user, DeleteUserAction $action): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $deleted = $action->execute($request->user(), $user);

        if (! $deleted) {
            return back()->with('error', 'User tidak dapat dihapus (akun sendiri atau satu-satunya Admin aktif).');
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun user beserta seluruh data profil dan dokumen privatnya berhasil dihapus.');
    }
}
