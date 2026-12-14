<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetPurchaseDocumentController extends Controller
{
    /**
     * Menampilkan dokumen pembelian aset secara inline (PDF atau gambar)
     * dengan validasi login, status aktif, dan izin RBAC per satker.
     */
    public function view(Request $request, Asset $asset): StreamedResponse
    {
        $path = $this->authorizeAndResolvePath($request, $asset);
        $filename = $this->buildDownloadFilename($asset, $path);

        return Storage::disk('public')->response($path, $filename, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * Mengunduh dokumen pembelian aset sebagai lampiran
     * dengan validasi login, status aktif, dan izin RBAC per satker.
     */
    public function download(Request $request, Asset $asset): StreamedResponse
    {
        $path = $this->authorizeAndResolvePath($request, $asset);
        $filename = $this->buildDownloadFilename($asset, $path);

        return Storage::disk('public')->download($path, $filename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function authorizeAndResolvePath(Request $request, Asset $asset): string
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User
            && $user->isAktif()
            && $user->hasUnitPermission('aset.view', $asset->satker_id),
            403
        );

        $path = trim((string) ($asset->dokumen_pembelian ?? ''));

        if ($path === '' || str_contains($path, '..') || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return $path;
    }

    protected function buildDownloadFilename(Asset $asset, string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $safeCode = Str::slug((string) ($asset->kode_aset ?: 'aset-'.$asset->getKey()));

        return $extension !== ''
            ? "dokumen-pembelian-{$safeCode}.{$extension}"
            : "dokumen-pembelian-{$safeCode}";
    }
}
