<?php

namespace Tests\Feature;

use App\Filament\Resources\AssetResource\Pages\ListAssets;
use App\Models\Asset;
use App\Models\KategoriAset;
use App\Models\User;
use App\Services\AssetExportService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssetExportReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->admin = User::where('email', 'admin@kp.ac.id')->first();
    }

    public function test_service_can_build_query_with_filters(): void
    {
        $service = app(AssetExportService::class);
        $kategori = KategoriAset::first();

        $query = $service->buildQuery([
            'kategori_id' => $kategori->id,
            'status' => 'Baik',
        ]);

        $this->assertGreaterThanOrEqual(0, $query->count());
    }

    public function test_service_can_export_pdf(): void
    {
        $service = app(AssetExportService::class);
        $assets = Asset::take(5)->get();

        $response = $service->exportPdf($assets, [
            'kategori' => 'Semua',
            'lokasi' => 'Semua',
            'status' => 'Semua',
            'periode' => 'Semua',
        ], download: true);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_pdf_export_embeds_local_unsada_logo_offline(): void
    {
        $this->assertFileExists(public_path('images/logo-unsada.png'));

        $service = app(AssetExportService::class);
        $logoDataUri = $service->getUnsadaLogoDataUri();

        $this->assertNotNull($logoDataUri);
        $this->assertStringStartsWith('data:image/png;base64,', $logoDataUri);

        $html = view('reports.asset-report-pdf', [
            'assets' => Asset::take(2)->get(),
            'filterLabels' => [],
            'totalAset' => 2,
            'totalHargaBeli' => 1000000,
            'totalNilaiSisa' => 100000,
            'statusCounts' => ['Baik' => 2, 'Rusak' => 0, 'Diperbaiki' => 0, 'Hilang' => 0, 'Dihapuskan' => 0],
            'printedBy' => $this->admin->name,
            'printedAt' => '08 Desember 2026 23:00 WIB',
            'logoDataUri' => $logoDataUri,
        ])->render();

        $this->assertStringContainsString('UNIVERSITAS DARMA PERSADA', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.assets.pdf', ['mode' => 'preview']));
        $response->assertSuccessful();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertGreaterThan(20000, strlen($response->getContent()));
    }

    public function test_service_can_export_excel(): void
    {
        $service = app(AssetExportService::class);
        $assets = Asset::take(5)->get();

        $response = $service->exportExcel($assets, [
            'kategori' => 'Semua',
            'lokasi' => 'Semua',
            'status' => 'Semua',
            'periode' => 'Semua',
        ]);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
    }

    public function test_authenticated_user_can_access_pdf_report_route(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports.assets.pdf', ['mode' => 'preview']));

        $response->assertSuccessful();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_authenticated_user_can_access_excel_report_route(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports.assets.excel'));

        $response->assertSuccessful();
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
    }

    public function test_unauthenticated_user_cannot_access_export_routes(): void
    {
        $responsePdf = $this->get(route('admin.reports.assets.pdf'));
        $responsePdf->assertRedirect(route('filament.admin.auth.login'));

        $responseExcel = $this->get(route('admin.reports.assets.excel'));
        $responseExcel->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_list_assets_has_export_laporan_action(): void
    {
        Livewire::actingAs($this->admin);

        Livewire::test(ListAssets::class)
            ->assertSuccessful()
            ->assertActionExists('export_laporan');
    }

    public function test_list_assets_can_download_pdf_via_action(): void
    {
        Livewire::actingAs($this->admin);

        Livewire::test(ListAssets::class)
            ->callAction('export_laporan', [
                'format' => 'pdf',
            ])
            ->assertFileDownloaded();
    }

    public function test_list_assets_can_download_excel_via_action(): void
    {
        Livewire::actingAs($this->admin);

        Livewire::test(ListAssets::class)
            ->callAction('export_laporan', [
                'format' => 'excel',
            ])
            ->assertFileDownloaded();
    }

    public function test_asset_table_bulk_action_can_export_pdf(): void
    {
        Livewire::actingAs($this->admin);
        $assets = Asset::take(2)->get();

        Livewire::test(ListAssets::class)
            ->callTableBulkAction('export_terpilih_pdf', $assets)
            ->assertFileDownloaded();
    }

    public function test_asset_table_bulk_action_can_export_excel(): void
    {
        Livewire::actingAs($this->admin);
        $assets = Asset::take(2)->get();

        Livewire::test(ListAssets::class)
            ->callTableBulkAction('export_terpilih_excel', $assets)
            ->assertFileDownloaded();
    }
}
