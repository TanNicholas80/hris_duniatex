<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Profile\SyncEducationSkillsAction;
use App\Actions\Profile\SyncFamilyMembersAction;
use App\Actions\Profile\SyncOrganizationsAction;
use App\Actions\Profile\SyncWorkHistoriesAction;
use App\Actions\Profile\UpdateAdditionalInfoAction;
use App\Actions\Profile\UpdateContractAction;
use App\Actions\Profile\UpdateEmploymentStatusAction;
use App\Actions\Profile\UpdateIdentityAction;
use App\Actions\Profile\UpdatePayrollAction;
use App\Http\Requests\Profile\SyncEducationSkillsRequest;
use App\Http\Requests\Profile\SyncFamilyMembersRequest;
use App\Http\Requests\Profile\SyncOrganizationsRequest;
use App\Http\Requests\Profile\SyncWorkHistoriesRequest;
use App\Http\Requests\Profile\UpdateAdditionalInfoRequest;
use App\Http\Requests\Profile\UpdateContractRequest;
use App\Http\Requests\Profile\UpdateEmploymentStatusRequest;
use App\Http\Requests\Profile\UpdateIdentityRequest;
use App\Http\Requests\Profile\UpdatePayrollRequest;
use App\Services\ProfileFormDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileFormDataService $formDataService,
    ) {}

    public function edit(Request $request): View
    {
        $actor = $request->user();
        $data = $this->formDataService->prepareForEditor($actor, $actor);
        $requestedTab = $request->string('tab', 'identity')->toString();
        $activeTab = in_array($requestedTab, $data['readableSections'], true)
            ? $requestedTab
            : ($data['readableSections'][0] ?? 'identity');

        return view('profiles.edit', [
            ...$data,
            'activeTab' => $activeTab,
            'routes' => [
                'identity' => route('profile.identity.update'),
                'family' => route('profile.family.update'),
                'education' => route('profile.education-skills.update'),
                'work' => route('profile.work-histories.update'),
                'organizations' => route('profile.organizations.update'),
                'additional' => route('profile.additional.update'),
                'contract' => route('profile.contract.update'),
                'payroll' => route('profile.payroll.update'),
                'employment' => route('profile.employment-status.update'),
            ],
        ]);
    }

    public function updateIdentity(UpdateIdentityRequest $request, UpdateIdentityAction $action): RedirectResponse
    {
        $action->execute(
            $request->user(),
            $request->validated(),
            $request->file('photo'),
            $request->file('ktp_file'),
            $request->file('kk_file'),
        );

        return redirect()
            ->route('profile.edit', ['tab' => 'identity'])
            ->with('success', 'Identitas Diri berhasil disimpan.');
    }

    public function updateFamily(SyncFamilyMembersRequest $request, SyncFamilyMembersAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated('members', []));

        return redirect()
            ->route('profile.edit', ['tab' => 'family'])
            ->with('success', 'Susunan Keluarga berhasil disimpan.');
    }

    public function updateEducationSkills(SyncEducationSkillsRequest $request, SyncEducationSkillsAction $action): RedirectResponse
    {
        $action->execute(
            $request->user(),
            $request->validated('educations', []),
            $request->validated('courses', []),
            $request->validated('languages', []),
        );

        return redirect()
            ->route('profile.edit', ['tab' => 'education'])
            ->with('success', 'Pendidikan & Ketrampilan berhasil disimpan.');
    }

    public function updateWorkHistories(SyncWorkHistoriesRequest $request, SyncWorkHistoriesAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated('work_histories', []));

        return redirect()
            ->route('profile.edit', ['tab' => 'work'])
            ->with('success', 'Riwayat Pekerjaan berhasil disimpan.');
    }

    public function updateOrganizations(SyncOrganizationsRequest $request, SyncOrganizationsAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated('organizations', []));

        return redirect()
            ->route('profile.edit', ['tab' => 'organizations'])
            ->with('success', 'Kegiatan Lain / Organisasi berhasil disimpan.');
    }

    public function updateAdditional(UpdateAdditionalInfoRequest $request, UpdateAdditionalInfoAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated());

        return redirect()
            ->route('profile.edit', ['tab' => 'additional'])
            ->with('success', 'Keterangan Lain berhasil disimpan.');
    }

    public function updateContract(UpdateContractRequest $request, UpdateContractAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated());

        return redirect()
            ->route('profile.edit', ['tab' => 'contract'])
            ->with('success', 'Kontrak Kerja berhasil disimpan.');
    }

    public function updatePayroll(UpdatePayrollRequest $request, UpdatePayrollAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated());

        return redirect()
            ->route('profile.edit', ['tab' => 'payroll'])
            ->with('success', 'Data Penggajian berhasil disimpan.');
    }

    public function updateEmploymentStatus(UpdateEmploymentStatusRequest $request, UpdateEmploymentStatusAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated());

        return redirect()
            ->route('profile.edit', ['tab' => 'employment'])
            ->with('success', 'Status Karyawan berhasil disimpan.');
    }
}
