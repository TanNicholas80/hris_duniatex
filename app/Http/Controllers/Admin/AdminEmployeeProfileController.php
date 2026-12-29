<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Profile\SyncEducationSkillsAction;
use App\Actions\Profile\SyncFamilyMembersAction;
use App\Actions\Profile\SyncOrganizationsAction;
use App\Actions\Profile\SyncWorkHistoriesAction;
use App\Actions\Profile\UpdateAdditionalInfoAction;
use App\Actions\Profile\UpdateContractAction;
use App\Actions\Profile\UpdateEmploymentStatusAction;
use App\Actions\Profile\UpdateIdentityAction;
use App\Actions\Profile\UpdatePayrollAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\SyncEducationSkillsRequest;
use App\Http\Requests\Profile\SyncFamilyMembersRequest;
use App\Http\Requests\Profile\SyncOrganizationsRequest;
use App\Http\Requests\Profile\SyncWorkHistoriesRequest;
use App\Http\Requests\Profile\UpdateAdditionalInfoRequest;
use App\Http\Requests\Profile\UpdateContractRequest;
use App\Http\Requests\Profile\UpdateEmploymentStatusRequest;
use App\Http\Requests\Profile\UpdateIdentityRequest;
use App\Http\Requests\Profile\UpdatePayrollRequest;
use App\Models\User;
use App\Services\ProfileFormDataService;
use App\Support\RolePermissionMatrix;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminEmployeeProfileController extends Controller
{
    public function __construct(
        private readonly ProfileFormDataService $formDataService,
    ) {}

    public function show(Request $request, User $user): View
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
            'familyMembers.gender',
            'familyMembers.educationLevel',
            'familyMembers.occupationMaster',
            'educations',
            'courses',
            'languages',
            'workHistories',
            'organizations',
        ]);

        return view('admin.users.profile-show', [
            'targetUser' => $user,
            'profile' => $user->profile,
            'permissions' => RolePermissionMatrix::forRole($request->user()->role),
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $actor = $request->user();
        $data = $this->formDataService->prepareForEditor($user, $actor);
        $requestedTab = $request->string('tab', 'identity')->toString();
        $activeTab = in_array($requestedTab, $data['readableSections'], true)
            ? $requestedTab
            : ($data['readableSections'][0] ?? 'identity');

        return view('admin.users.profile-edit', [
            ...$data,
            'activeTab' => $activeTab,
            'routes' => [
                'identity' => route('admin.users.profile.identity.update', $user),
                'family' => route('admin.users.profile.family.update', $user),
                'education' => route('admin.users.profile.education-skills.update', $user),
                'work' => route('admin.users.profile.work-histories.update', $user),
                'organizations' => route('admin.users.profile.organizations.update', $user),
                'additional' => route('admin.users.profile.additional.update', $user),
                'contract' => route('admin.users.profile.contract.update', $user),
                'payroll' => route('admin.users.profile.payroll.update', $user),
                'employment' => route('admin.users.profile.employment-status.update', $user),
            ],
        ]);
    }

    public function updateIdentity(UpdateIdentityRequest $request, User $user, UpdateIdentityAction $action): RedirectResponse
    {
        $action->execute(
            $user,
            $request->validated(),
            $request->file('photo'),
            $request->file('ktp_file'),
            $request->file('kk_file'),
        );

        return redirect()
            ->route('admin.users.profile.edit', ['user' => $user, 'tab' => 'identity'])
            ->with('success', "Identitas Diri {$user->name} berhasil diperbarui.");
    }

    public function updateFamily(SyncFamilyMembersRequest $request, User $user, SyncFamilyMembersAction $action): RedirectResponse
    {
        $action->execute($user, $request->validated('members', []));

        return redirect()
            ->route('admin.users.profile.edit', ['user' => $user, 'tab' => 'family'])
            ->with('success', "Susunan Keluarga {$user->name} berhasil diperbarui.");
    }

    public function updateEducationSkills(SyncEducationSkillsRequest $request, User $user, SyncEducationSkillsAction $action): RedirectResponse
    {
        $action->execute(
            $user,
            $request->validated('educations', []),
            $request->validated('courses', []),
            $request->validated('languages', []),
        );

        return redirect()
            ->route('admin.users.profile.edit', ['user' => $user, 'tab' => 'education'])
            ->with('success', "Pendidikan & Ketrampilan {$user->name} berhasil diperbarui.");
    }

    public function updateWorkHistories(SyncWorkHistoriesRequest $request, User $user, SyncWorkHistoriesAction $action): RedirectResponse
    {
        $action->execute($user, $request->validated('work_histories', []));

        return redirect()
            ->route('admin.users.profile.edit', ['user' => $user, 'tab' => 'work'])
            ->with('success', "Riwayat Pekerjaan {$user->name} berhasil diperbarui.");
    }

    public function updateOrganizations(SyncOrganizationsRequest $request, User $user, SyncOrganizationsAction $action): RedirectResponse
    {
        $action->execute($user, $request->validated('organizations', []));

        return redirect()
            ->route('admin.users.profile.edit', ['user' => $user, 'tab' => 'organizations'])
            ->with('success', "Kegiatan Lain {$user->name} berhasil diperbarui.");
    }

    public function updateAdditional(UpdateAdditionalInfoRequest $request, User $user, UpdateAdditionalInfoAction $action): RedirectResponse
    {
        $action->execute($user, $request->validated());

        return redirect()
            ->route('admin.users.profile.edit', ['user' => $user, 'tab' => 'additional'])
            ->with('success', "Keterangan Lain {$user->name} berhasil diperbarui.");
    }

    public function updateContract(UpdateContractRequest $request, User $user, UpdateContractAction $action): RedirectResponse
    {
        $action->execute($user, $request->validated());

        return redirect()
            ->route('admin.users.profile.edit', ['user' => $user, 'tab' => 'contract'])
            ->with('success', "Kontrak Kerja {$user->name} berhasil diperbarui.");
    }

    public function updatePayroll(UpdatePayrollRequest $request, User $user, UpdatePayrollAction $action): RedirectResponse
    {
        $action->execute($user, $request->validated());

        return redirect()
            ->route('admin.users.profile.edit', ['user' => $user, 'tab' => 'payroll'])
            ->with('success', "Data Penggajian {$user->name} berhasil diperbarui.");
    }

    public function updateEmploymentStatus(UpdateEmploymentStatusRequest $request, User $user, UpdateEmploymentStatusAction $action): RedirectResponse
    {
        $action->execute($user, $request->validated());

        return redirect()
            ->route('admin.users.profile.edit', ['user' => $user, 'tab' => 'employment'])
            ->with('success', "Status Karyawan {$user->name} berhasil diperbarui.");
    }
}
