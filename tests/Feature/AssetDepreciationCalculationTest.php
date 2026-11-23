<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\KategoriAset;
use App\Models\LokasiAset;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetDepreciationCalculationTest extends TestCase
{
    use RefreshDatabase;

    private KategoriAset $kategori;

    private LokasiAset $lokasi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategori = KategoriAset::create(['kode_kategori' => 'KAT-DEP', 'nama_kategori' => 'Elektronik', 'is_aktif' => true]);
        $this->lokasi = LokasiAset::create(['kode_lokasi' => 'LOK-DEP', 'nama_lokasi' => 'Gudang Utama', 'is_aktif' => true]);
    }

    private function makeAsset(array $attributes = []): Asset
    {
        return Asset::create(array_merge([
            'kode_aset' => 'AST-DEP-'.uniqid(),
            'nama_aset' => 'Laptop Testing',
            'kategori_id' => $this->kategori->id,
            'lokasi_id' => $this->lokasi->id,
            'tanggal_beli' => now()->subYears(2)->toDateString(),
            'harga_beli' => 12000000,
            'nilai_sisa' => 2000000,
            'umur_ekonomis' => 5,
            'status' => 'Baik',
        ], $attributes));
    }

    public function test_straight_line_depreciation_calculations(): void
    {
        Carbon::setTestNow('2026-11-12');

        $asset = $this->makeAsset([
            'tanggal_beli' => '2024-11-12', // 2 years = 24 months
            'harga_beli' => 12000000,
            'nilai_sisa' => 2000000,
            'umur_ekonomis' => 5,
        ]);

        // (12,000,000 - 2,000,000) / 5 = 2,000,000 / year
        $this->assertEquals(2000000, $asset->beban_depresiasi_tahunan);

        // 2,000,000 / 12 = 166,666.67 / month
        $this->assertEqualsWithDelta(166666.67, $asset->beban_depresiasi_bulanan, 0.1);

        $this->assertEquals(24, $asset->bulan_pemakaian);

        // 24 * (10,000,000 / 60) = 4,000,000
        $this->assertEqualsWithDelta(4000000, $asset->akumulasi_depresiasi, 1.0);

        // 12,000,000 - 4,000,000 = 8,000,000
        $this->assertEqualsWithDelta(8000000, $asset->nilai_buku_saat_ini, 1.0);

        // 8,000,000 / 12,000,000 = 66.67%
        $this->assertEqualsWithDelta(66.67, $asset->persentase_nilai_buku, 0.1);

        $this->assertEquals('Aktif Menyusut', $asset->status_depresiasi);

        Carbon::setTestNow();
    }

    public function test_depreciation_is_capped_at_salvage_value_when_expired(): void
    {
        Carbon::setTestNow('2026-11-12');

        $asset = $this->makeAsset([
            'tanggal_beli' => '2020-11-12', // 6 years ago, umur_ekonomis is 5
            'harga_beli' => 10000000,
            'nilai_sisa' => 1000000,
            'umur_ekonomis' => 5,
        ]);

        $this->assertEquals(9000000, $asset->akumulasi_depresiasi);
        $this->assertEquals(1000000, $asset->nilai_buku_saat_ini);
        $this->assertEquals('Habis Masa Ekonomis', $asset->status_depresiasi);

        Carbon::setTestNow();
    }

    public function test_depreciation_for_future_purchase_date(): void
    {
        $asset = $this->makeAsset([
            'tanggal_beli' => now()->addMonths(2)->toDateString(),
            'harga_beli' => 5000000,
            'nilai_sisa' => 500000,
            'umur_ekonomis' => 3,
        ]);

        $this->assertEquals(0, $asset->bulan_pemakaian);
        $this->assertEquals(0, $asset->akumulasi_depresiasi);
        $this->assertEquals(5000000, $asset->nilai_buku_saat_ini);
        $this->assertEquals('Belum Menyusut', $asset->status_depresiasi);
    }

    public function test_edge_cases_zero_umur_or_salvage_higher_than_cost(): void
    {
        $zeroAgeAsset = $this->makeAsset([
            'umur_ekonomis' => 0,
            'harga_beli' => 5000000,
            'nilai_sisa' => 1000000,
        ]);

        $this->assertEquals(0, $zeroAgeAsset->beban_depresiasi_tahunan);
        $this->assertEquals(0, $zeroAgeAsset->beban_depresiasi_bulanan);
        $this->assertEquals(5000000, $zeroAgeAsset->nilai_buku_saat_ini);

        $highSalvageAsset = $this->makeAsset([
            'umur_ekonomis' => 5,
            'harga_beli' => 5000000,
            'nilai_sisa' => 6000000, // Higher than cost
        ]);

        $this->assertEquals(0, $highSalvageAsset->beban_depresiasi_tahunan);
        $this->assertEquals(5000000, $highSalvageAsset->nilai_buku_saat_ini);
    }

    public function test_jadwal_depresiasi_generates_accurate_yearly_breakdown(): void
    {
        $asset = $this->makeAsset([
            'tanggal_beli' => '2023-01-15',
            'harga_beli' => 10000000,
            'nilai_sisa' => 2000000,
            'umur_ekonomis' => 4,
        ]);

        $jadwal = $asset->jadwal_depresiasi;

        $this->assertCount(4, $jadwal);

        // Year 1
        $this->assertEquals(1, $jadwal[0]['tahun_ke']);
        $this->assertEquals(2023, $jadwal[0]['tahun_kalender']);
        $this->assertEquals(10000000, $jadwal[0]['nilai_awal']);
        $this->assertEquals(2000000, $jadwal[0]['beban_depresiasi']);
        $this->assertEquals(2000000, $jadwal[0]['akumulasi_depresiasi']);
        $this->assertEquals(8000000, $jadwal[0]['nilai_akhir']);

        // Year 4 (final year)
        $this->assertEquals(4, $jadwal[3]['tahun_ke']);
        $this->assertEquals(2026, $jadwal[3]['tahun_kalender']);
        $this->assertEquals(4000000, $jadwal[3]['nilai_awal']);
        $this->assertEquals(2000000, $jadwal[3]['beban_depresiasi']);
        $this->assertEquals(8000000, $jadwal[3]['akumulasi_depresiasi']);
        $this->assertEquals(2000000, $jadwal[3]['nilai_akhir']); // matches nilai_sisa
    }

    public function test_scopes_aktif_menyusut_and_habis_masa_ekonomis(): void
    {
        Carbon::setTestNow('2026-11-12');

        $active = $this->makeAsset([
            'tanggal_beli' => '2024-01-01', // 2 years old
            'umur_ekonomis' => 5,
        ]);

        $expired = $this->makeAsset([
            'tanggal_beli' => '2019-01-01', // 7 years old
            'umur_ekonomis' => 5,
        ]);

        $activeIds = Asset::aktifMenyusut()->pluck('id')->all();
        $expiredIds = Asset::habisMasaEkonomis()->pluck('id')->all();

        $this->assertContains($active->id, $activeIds);
        $this->assertNotContains($expired->id, $activeIds);

        $this->assertContains($expired->id, $expiredIds);
        $this->assertNotContains($active->id, $expiredIds);

        Carbon::setTestNow();
    }

    public function test_annual_depreciation_percentage_is_calculated_automatically(): void
    {
        $asset = $this->makeAsset([
            'tanggal_beli' => '2024-01-01',
            'harga_beli' => 10000000,
            'nilai_sisa' => 2000000,
            'umur_ekonomis' => 4,
        ]);

        // Beban/tahun = (10jt - 2jt) / 4 = 2jt -> 20% dari 10jt
        $this->assertEquals(20.0, $asset->persen_depresiasi_tahunan_efektif);
        $this->assertFalse($asset->is_depresiasi_manual);

        $jadwal = $asset->jadwal_depresiasi;
        $this->assertEquals(20.0, $jadwal[0]['persen_depresiasi']);
        $this->assertFalse($jadwal[0]['is_adjusted']);
    }

    public function test_custom_annual_percentage_override_updates_depreciation(): void
    {
        Carbon::setTestNow('2026-01-01');

        $asset = $this->makeAsset([
            'tanggal_beli' => '2024-01-01', // 2 years = 24 months
            'harga_beli' => 10000000,
            'nilai_sisa' => 2000000,
            'umur_ekonomis' => 4,
            'persen_depresiasi_tahunan' => 25.0, // 2.5jt / tahun
            'catatan_depresiasi' => 'Pemakaian intensif 24 jam',
        ]);

        $this->assertTrue($asset->is_depresiasi_manual);
        $this->assertEquals(25.0, $asset->persen_depresiasi_tahunan_efektif);
        $this->assertEquals(2500000, $asset->beban_depresiasi_tahunan);
        $this->assertEqualsWithDelta(5000000, $asset->akumulasi_depresiasi, 1.0);
        $this->assertEqualsWithDelta(5000000, $asset->nilai_buku_saat_ini, 1.0);
        $this->assertEquals(50.0, $asset->persentase_terdepresiasi);

        // Year 4 should clamp cleanly to nilai_sisa (2,000,000)
        $jadwal = $asset->jadwal_depresiasi;
        $this->assertEquals(2000000, $jadwal[3]['nilai_akhir']);

        Carbon::setTestNow();
    }

    public function test_per_year_depreciation_adjustments_override_schedule_and_book_value(): void
    {
        Carbon::setTestNow('2026-01-01');

        $asset = $this->makeAsset([
            'tanggal_beli' => '2024-01-01', // 2 full years elapsed
            'harga_beli' => 10000000,
            'nilai_sisa' => 2000000,
            'umur_ekonomis' => 4,
            'penyesuaian_depresiasi' => [
                [
                    'tahun_ke' => 1,
                    'persen_depresiasi' => 15.0,
                    'beban_depresiasi' => 1500000,
                    'keterangan' => 'Pemakaian ringan',
                ],
                [
                    'tahun_ke' => 2,
                    'persen_depresiasi' => 35.0,
                    'beban_depresiasi' => 3500000,
                    'keterangan' => 'Kerusakan panel layar',
                ],
            ],
        ]);

        $this->assertTrue($asset->is_depresiasi_manual);

        $jadwal = $asset->jadwal_depresiasi;
        // Year 1 adjusted
        $this->assertEquals(1500000, $jadwal[0]['beban_depresiasi']);
        $this->assertEquals(15.0, $jadwal[0]['persen_depresiasi']);
        $this->assertTrue($jadwal[0]['is_adjusted']);
        $this->assertEquals('Pemakaian ringan', $jadwal[0]['keterangan']);
        $this->assertEquals(8500000, $jadwal[0]['nilai_akhir']);

        // Year 2 adjusted
        $this->assertEquals(3500000, $jadwal[1]['beban_depresiasi']);
        $this->assertEquals(35.0, $jadwal[1]['persen_depresiasi']);
        $this->assertTrue($jadwal[1]['is_adjusted']);
        $this->assertEquals('Kerusakan panel layar', $jadwal[1]['keterangan']);
        $this->assertEquals(5000000, $jadwal[1]['nilai_akhir']);

        // After 2 full years: accumulation = 1.5jt + 3.5jt = 5jt, book value = 5jt
        $this->assertEqualsWithDelta(5000000, $asset->akumulasi_depresiasi, 1.0);
        $this->assertEqualsWithDelta(5000000, $asset->nilai_buku_saat_ini, 1.0);

        Carbon::setTestNow();
    }
}
