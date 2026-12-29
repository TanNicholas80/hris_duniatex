<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Users\CreateEmployeeUserAction;
use App\Actions\Users\DeleteUserAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\MasterJobTitle;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use App\Models\MasterPlant;
use App\Models\User;
use App\Queries\UserFilterQuery;
use App\Support\ColumnFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $perPage = ColumnFilter::extractPerPage($request);
        $users = $this->filterQuery->apply($request)->paginate($perPage)->withQueryString();
        $kpis = $this->filterQuery->kpis();
        $activeSorts = ColumnFilter::extractSorts($request, UserFilterQuery::SORTABLE_COLUMNS);
        $activeFilters = ColumnFilter::extract($request, UserFilterQuery::FILTERABLE_COLUMNS);

        return view('admin.users.index', [
            'users' => $users,
            'kpis' => $kpis,
            'search' => $request->string('q')->toString(),
            'activeFilters' => $activeFilters,
            'activeSorts' => $activeSorts,
            'perPage' => $perPage,
            'perPageOptions' => ColumnFilter::PER_PAGE_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => UserRole::cases(),
            'nationalities' => MasterNationality::active()->ordered()->get(),
            'mpps' => MasterMpp::active()->ordered()->get(),
            'jobTitles' => MasterJobTitle::active()->ordered()->get(),
            'plants' => MasterPlant::active()->ordered()->get(),
        ]);
    }

    public function store(StoreUserRequest $request, CreateEmployeeUserAction $action): RedirectResponse
    {
        $action->execute([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
            'facility_house' => $request->boolean('facility_house'),
            'facility_car' => $request->boolean('facility_car'),
            'is_blacklisted' => $request->boolean('is_blacklisted'),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun user dan data karyawan baru berhasil dibuat.');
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

        if ($actor->id === $user->id && (! $nextRole->isAdmin() || ! $nextActive)) {
            return back()
                ->withInput()
                ->with('error', 'Anda tidak dapat menonaktifkan atau mencabut role Admin pada akun Anda sendiri.');
        }

        $updated = DB::transaction(function () use ($user, $validated, $nextRole, $nextActive): bool {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->isAdmin() && $lockedUser->is_active && (! $nextRole->isAdmin() || ! $nextActive)) {
                $activeAdmins = User::whereIn('role', UserRole::adminValues())
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->count();

                if ($activeAdmins <= 1) {
                    return false;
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

            $lockedUser->update($payload);

            return true;
        });

        if (! $updated) {
            return back()
                ->withInput()
                ->with('error', 'Tidak dapat menonaktifkan atau mengubah role satu-satunya Admin aktif.');
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data akun user berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $result = DB::transaction(function () use ($user): ?bool {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->isAdmin() && $lockedUser->is_active) {
                $activeAdmins = User::whereIn('role', UserRole::adminValues())
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->count();

                if ($activeAdmins <= 1) {
                    return null;
                }
            }

            $nextState = ! $lockedUser->is_active;
            $lockedUser->update(['is_active' => $nextState]);

            return $nextState;
        });

        if ($result === null) {
            return back()->with('error', 'Tidak dapat menonaktifkan satu-satunya Admin aktif.');
        }

        $statusLabel = $result ? 'diaktifkan' : 'dinonaktifkan';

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
