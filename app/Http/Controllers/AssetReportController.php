<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AssetExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class AssetReportController extends Controller
{
    public function __construct(
        protected AssetExportService $exportService
    ) {}

    /**
     * Export laporan aset dalam format PDF.
     */
    public function pdf(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasUnitPermission('aset.export'), 403);

        $filters = $this->extractFilters($request);
        $filterLabels = $this->exportService->getFilterLabels($filters);
        $query = $this->exportService->buildQuery($filters, $user);

        $download = $request->query('mode', 'download') === 'download';

        return $this->exportService->exportPdf($query, $filterLabels, $download);
    }

    /**
     * Export laporan aset dalam format Excel (.xlsx).
     */
    public function excel(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasUnitPermission('aset.export'), 403);

        $filters = $this->extractFilters($request);
        $filterLabels = $this->exportService->getFilterLabels($filters);
        $query = $this->exportService->buildQuery($filters, $user);

        return $this->exportService->exportExcel($query, $filterLabels);
    }

    /**
     * Ekstraksi filter dari request parameters.
     *
     * @return array<string, mixed>
     */
    protected function extractFilters(Request $request): array
    {
        $assetIds = $request->input('asset_ids');
        if (is_string($assetIds)) {
            $assetIds = array_filter(explode(',', $assetIds));
        }

        return [
            'kategori_id' => $request->input('kategori_id'),
            'lokasi_id' => $request->input('lokasi_id'),
            'satker_id' => $request->input('satker_id'),
            'status' => $request->input('status'),
            'tanggal_dari' => $request->input('tanggal_dari'),
            'tanggal_sampai' => $request->input('tanggal_sampai'),
            'asset_ids' => $assetIds,
            'search' => $request->input('search'),
        ];
    }
}
