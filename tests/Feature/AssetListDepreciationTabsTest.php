<?php

namespace Tests\Feature;

use App\Filament\Resources\AssetResource\Pages\ListAssets;
use App\Models\Asset;
use App\Models\KategoriAset;
use App\Models\LokasiAset;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssetListDepreciationTabsTest extends TestCase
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

    public function test_list_assets_renders_depreciation_tabs_and_filters_correctly(): void
    {
        Carbon::setTestNow('2026-11-12');

        $kategori = KategoriAset::first();
        $lokasi = LokasiAset::first();

        $activeAsset = Asset::create([
            'kode_aset' => 'AST-ACTIVE-1',
            'nama_aset' => 'Laptop Aktif Menyusut',
            'kategori_id' => $kategori->id,
            'lokasi_id' => $lokasi->id,
            'tanggal_beli' => '2024-01-01', // 2 years old
            'harga_beli' => 10000000,
            'nilai_sisa' => 1000000,
            'umur_ekonomis' => 5,
            'status' => 'Baik',
        ]);

        $expiredAsset = Asset::create([
            'kode_aset' => 'AST-EXPIRED-1',
            'nama_aset' => 'Komputer Habis Masa Ekonomis',
            'kategori_id' => $kategori->id,
            'lokasi_id' => $lokasi->id,
            'tanggal_beli' => '2018-01-01', // 8 years old
            'harga_beli' => 8000000,
            'nilai_sisa' => 800000,
            'umur_ekonomis' => 5,
            'status' => 'Baik',
        ]);

        Livewire::actingAs($this->admin);

        // Test tab 'aktif_menyusut'
        Livewire::test(ListAssets::class)
            ->set('activeTab', 'aktif_menyusut')
            ->assertCanSeeTableRecords([$activeAsset])
            ->assertCanNotSeeTableRecords([$expiredAsset]);

        // Test tab 'habis_ekonomis'
        Livewire::test(ListAssets::class)
            ->set('activeTab', 'habis_ekonomis')
            ->assertCanSeeTableRecords([$expiredAsset])
            ->assertCanNotSeeTableRecords([$activeAsset]);

        Carbon::setTestNow();
    }
}
