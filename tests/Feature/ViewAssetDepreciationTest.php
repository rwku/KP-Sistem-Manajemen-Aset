<?php

namespace Tests\Feature;

use App\Filament\Resources\AssetResource\Pages\ViewAsset;
use App\Models\Asset;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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
        $response->assertSee('Kalkulasi Depresiasi');
        $response->assertSee('Tarif Penyusutan / Tahun');
        $response->assertSee('20%');
        $response->assertSee('Otomatis (Garis Lurus)');
        $response->assertSee('Jadwal Penyusutan Tahunan');
        $response->assertSee('Penyusutan (%)');
    }

    public function test_can_adjust_depreciation_via_view_asset_action(): void
    {
        Livewire::actingAs($this->admin);

        $asset = Asset::first();
        $asset->update([
            'harga_beli' => 10000000,
            'nilai_sisa' => 2000000,
            'umur_ekonomis' => 4,
            'tanggal_beli' => '2024-01-01',
        ]);

        Livewire::test(ViewAsset::class, ['record' => $asset->getKey()])
            ->assertActionExists('sesuaikan_depresiasi')
            ->callAction('sesuaikan_depresiasi', data: [
                'umur_ekonomis' => 4,
                'nilai_sisa' => 2000000,
                'persen_depresiasi_tahunan' => 25,
                'catatan_depresiasi' => 'Penyesuaian kondisi lapangan unit IJK',
                'penyesuaian_depresiasi' => [
                    [
                        'tahun_ke' => 1,
                        'persen_depresiasi' => 15,
                        'beban_depresiasi' => 1500000,
                        'keterangan' => 'Pemakaian ringan tahun pertama',
                    ],
                    [
                        'tahun_ke' => 2,
                        'persen_depresiasi' => 35,
                        'beban_depresiasi' => 3500000,
                        'keterangan' => 'Kerusakan layar LCD',
                    ],
                ],
            ])
            ->assertHasNoActionErrors();

        $asset->refresh();

        $this->assertTrue($asset->is_depresiasi_manual);
        $this->assertEquals(25.0, (float) $asset->persen_depresiasi_tahunan);
        $this->assertEquals('Penyesuaian kondisi lapangan unit IJK', $asset->catatan_depresiasi);
        $this->assertCount(2, $asset->penyesuaian_depresiasi);

        $response = $this->actingAs($this->admin)->get('/admin/assets/'.$asset->getKey());
        $response->assertSuccessful();
        $response->assertSee('Disesuaikan Manual');
        $response->assertSee('Penyesuaian kondisi lapangan unit IJK');
        $response->assertSee('Kerusakan layar LCD');
    }

    public function test_can_reset_depreciation_to_automatic_via_view_asset_action(): void
    {
        Livewire::actingAs($this->admin);

        $asset = Asset::first();
        $asset->update([
            'harga_beli' => 10000000,
            'nilai_sisa' => 2000000,
            'umur_ekonomis' => 4,
            'tanggal_beli' => '2024-01-01',
            'persen_depresiasi_tahunan' => 25,
            'penyesuaian_depresiasi' => [
                [
                    'tahun_ke' => 1,
                    'persen_depresiasi' => 30,
                    'beban_depresiasi' => 3000000,
                    'keterangan' => 'Manual',
                ],
            ],
            'catatan_depresiasi' => 'Diubah manual',
        ]);

        Livewire::test(ViewAsset::class, ['record' => $asset->getKey()])
            ->assertActionExists('reset_depresiasi')
            ->callAction('reset_depresiasi')
            ->assertHasNoActionErrors();

        $asset->refresh();

        $this->assertFalse($asset->is_depresiasi_manual);
        $this->assertNull($asset->persen_depresiasi_tahunan);
        $this->assertNull($asset->penyesuaian_depresiasi);
        $this->assertNull($asset->catatan_depresiasi);
    }
}
