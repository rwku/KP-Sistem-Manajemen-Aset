<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewAssetDepreciationTest extends TestCase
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

    public function test_view_asset_renders_depreciation_section_and_schedule(): void
    {
        $asset = Asset::first();
        $asset->update([
            'harga_beli' => 15000000,
            'nilai_sisa' => 3000000,
            'umur_ekonomis' => 4,
            'tanggal_beli' => '2024-01-01',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/assets/'.$asset->getKey());

        $response->assertSuccessful();
        $response->assertSee('Kalkulasi Depresiasi & Nilai Buku');
        $response->assertSee('Beban Penyusutan / Tahun');
        $response->assertSee('Jadwal Penyusutan Tahunan');
    }
}
