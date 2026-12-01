<?php

namespace Tests\Feature;

use App\Filament\Widgets\AssetStatusChart;
use App\Filament\Widgets\AssetValuationByCategoryChart;
use App\Filament\Widgets\MaintenanceTerbaruWidget;
use App\Filament\Widgets\PeminjamanAktifWidget;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_super_admin_dashboard_renders_all_informative_sections_across_satkers(): void
    {
        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertSuccessful();
        $response->assertSee('Super Admin @ UPT-IJK');
        $response->assertSee('Semua Satker (Lintas Unit)');
        $response->assertSee('Total Nilai Buku Aset');
        $response->assertSee('Sedang Dipinjam');
        $response->assertSee('Antrean Maintenance');
        $response->assertSee('Ringkasan Aset &amp; Nilai Buku per Satuan Kerja', false);
        $response->assertSee('UPT-IJK');
        $response->assertSee('BPK');
        $response->assertSee('BUP');
        $response->assertSee('Unduh Rekap PDF');

        Livewire::actingAs($admin);
        Livewire::test(AssetStatusChart::class)->assertSuccessful();
        Livewire::test(AssetValuationByCategoryChart::class)->assertSuccessful();
        Livewire::test(PeminjamanAktifWidget::class)->assertSuccessful();
        Livewire::test(MaintenanceTerbaruWidget::class)->assertSuccessful();
    }

    public function test_staff_upt_ijk_dashboard_is_scoped_to_their_satker_only(): void
    {
        $staff = User::where('email', 'teknisi@kp.ac.id')->firstOrFail();

        $response = $this->actingAs($staff)->get('/admin');

        $response->assertSuccessful();
        $response->assertSee('Staff @ UPT-IJK');
        $response->assertSee('Terbatas pada 1 Satker');
        $response->assertSee('UPT Infrastruktur dan Jaringan Komputer');
        $response->assertDontSee('Biro Perencanaan dan Keuangan');
        $response->assertDontSee('Unduh Rekap PDF');
    }

    public function test_staff_keuangan_dashboard_shows_cross_satker_valuation_and_export_action(): void
    {
        $keuangan = User::where('email', 'keuangan@kp.ac.id')->firstOrFail();

        $response = $this->actingAs($keuangan)->get('/admin');

        $response->assertSuccessful();
        $response->assertSee('Staff Keuangan @ BPK');
        $response->assertSee('Semua Satker (Lintas Unit)');
        $response->assertSee('Unduh Rekap PDF');
        $response->assertSee('UPT Infrastruktur dan Jaringan Komputer');
        $response->assertSee('Biro Perencanaan dan Keuangan');

        $this->actingAs($keuangan);
        $this->assertFalse(PeminjamanAktifWidget::canView());
        $this->assertFalse(MaintenanceTerbaruWidget::canView());
    }
}
