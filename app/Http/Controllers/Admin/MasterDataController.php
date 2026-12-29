<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMasterDataRequest;
use App\Http\Requests\Admin\UpdateMasterDataRequest;
use App\Services\MasterDataService;
use App\Support\ColumnFilter;
use App\Support\MasterDataRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function __construct(
        private readonly MasterDataService $masterDataService
    ) {}

    public function index(Request $request, string $type = 'genders'): View
    {
        $currentConfig = MasterDataRegistry::resolve($type);
        $tabs = MasterDataRegistry::all();
        $search = $request->string('q')->toString();
        $activeFilters = ColumnFilter::extract($request, MasterDataService::FILTERABLE_COLUMNS);
        $activeSorts = ColumnFilter::extractSorts($request, MasterDataService::SORTABLE_COLUMNS);
        $perPage = ColumnFilter::extractPerPage($request);

        $items = $this->masterDataService->paginate(
            $type,
            $search,
            $activeFilters,
            $activeSorts,
            $perPage,
        );

        return view('admin.master-data.index', [
            'tabs' => $tabs,
            'currentType' => $type,
            'currentConfig' => $currentConfig,
            'items' => $items,
            'search' => $search,
            'activeFilters' => $activeFilters,
            'activeSorts' => $activeSorts,
            'perPage' => $perPage,
            'perPageOptions' => ColumnFilter::PER_PAGE_OPTIONS,
        ]);
    }

    public function store(StoreMasterDataRequest $request, string $type): RedirectResponse
    {
        $config = MasterDataRegistry::resolve($type);
        $this->masterDataService->create($type, $request->validated());

        return redirect()
            ->route('admin.master-data.index', ['type' => $type])
            ->with('success', "Data {$config['label']} berhasil ditambahkan.");
    }

    public function update(UpdateMasterDataRequest $request, string $type, int $id): RedirectResponse
    {
        $config = MasterDataRegistry::resolve($type);
        $this->masterDataService->update($type, $id, $request->validated());

        return redirect()
            ->route('admin.master-data.index', ['type' => $type])
            ->with('success', "Data {$config['label']} berhasil diperbarui.");
    }

    public function toggleStatus(string $type, int $id): RedirectResponse
    {
        $config = MasterDataRegistry::resolve($type);
        $record = $this->masterDataService->toggleStatus($type, $id);
        $statusLabel = $record->getAttribute('is_active') ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.master-data.index', ['type' => $type])
            ->with('success', "Data {$config['label']} berhasil {$statusLabel}.");
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $config = MasterDataRegistry::resolve($type);
        $deleted = $this->masterDataService->delete($type, $id);

        if (! $deleted) {
            return redirect()
                ->route('admin.master-data.index', ['type' => $type])
                ->with('error', "Data {$config['label']} tidak dapat dihapus karena masih digunakan oleh data karyawan. Silakan nonaktifkan saja.");
        }

        return redirect()
            ->route('admin.master-data.index', ['type' => $type])
            ->with('success', "Data {$config['label']} berhasil dihapus.");
    }
}
