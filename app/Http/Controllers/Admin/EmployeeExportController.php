<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Queries\UserFilterQuery;
use App\Services\Exports\EmployeeExcelExportService;
use App\Services\Exports\EmployeePdfExportService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeExportController extends Controller
{
    public function __construct(
        private readonly EmployeePdfExportService $pdfService,
        private readonly EmployeeExcelExportService $excelService,
        private readonly UserFilterQuery $filterQuery,
    ) {}

    public function pdf(Request $request, User $user): Response
    {
        return $this->pdfService->download($user, $request->user());
    }

    public function excelSingle(Request $request, User $user): StreamedResponse
    {
        $filename = 'data-karyawan-'.Str::slug($user->name ?: 'karyawan').'-'.$user->id.'.xlsx';

        return $this->excelService->download(new Collection([$user]), $filename, $request->user());
    }

    public function excelBulk(Request $request): StreamedResponse
    {
        $users = $this->filterQuery->apply($request)->get();
        $filename = 'rekap-data-karyawan-'.date('Ymd-His').'.xlsx';

        return $this->excelService->download($users, $filename, $request->user());
    }
}
