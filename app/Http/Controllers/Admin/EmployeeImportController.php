<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportEmployeesRequest;
use App\Services\Imports\EmployeeExcelImportService;
use App\Services\Imports\EmployeeExcelTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeImportController extends Controller
{
    public function __construct(
        private readonly EmployeeExcelTemplateService $templateService,
        private readonly EmployeeExcelImportService $importService,
    ) {}

    public function create(): View
    {
        return view('admin.users.import', [
            'importSummary' => session('import_summary'),
        ]);
    }

    public function template(): StreamedResponse
    {
        return $this->templateService->download();
    }

    public function store(ImportEmployeesRequest $request): RedirectResponse
    {
        $summary = $this->importService->import(
            $request->file('file'),
            $request->user(),
        );

        $flashType = $summary['failed'] > 0 ? 'error' : 'success';
        $message = $summary['total'] === 0
            ? 'Tidak ditemukan baris data pada file Excel yang diunggah.'
            : ($summary['failed'] === 0
                ? "Berhasil mengimpor {$summary['imported']} data karyawan."
                : "Import parsial selesai: {$summary['imported']} berhasil disimpan, {$summary['failed']} baris mengalami error. Silakan unduh file Excel Error untuk perbaikan.");

        return redirect()
            ->route('admin.users.import.create')
            ->with($flashType, $message)
            ->with('import_summary', $summary);
    }

    public function downloadErrors(Request $request, string $token): StreamedResponse
    {
        $path = "imports/errors/{$request->user()->id}/{$token}.xlsx";

        if (! Storage::disk('local')->exists($path)) {
            abort(404, 'File laporan error tidak ditemukan atau bukan milik Anda.');
        }

        $filename = 'error-upload-karyawan-'.date('Ymd-His').'.xlsx';

        return Storage::disk('local')->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
