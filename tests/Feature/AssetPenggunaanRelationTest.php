<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\KategoriAset;
use App\Models\LokasiAset;
use App\Models\PeminjamanAset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetPenggunaanRelationTest extends TestCase
{
    use RefreshDatabase;

    private function createAsset(): Asset
    {
        $kategori = KategoriAset::create(['kode_kategori' => 'KAT2', 'nama_kategori' => 'Peralatan', 'is_aktif' => true]);
        $lokasi = LokasiAset::create(['kode_lokasi' => 'LOK2', 'nama_lokasi' => 'Laboratorium', 'is_aktif' => true]);

        return Asset::create([
            'kode_aset' => 'AST-TEST-002',
            'nama_aset' => 'Proyektor Epson',
            'kategori_id' => $kategori->id,
            'lokasi_id' => $lokasi->id,
            'tanggal_beli' => now(),
            'status' => 'Baik',
        ]);
    }

    public function test_asset_has_tersedia_status_when_no_active_loan(): void
    {
        $asset = $this->createAsset();

        $this->assertNull($asset->peminjamanAktif);
        $this->assertEquals('Tersedia', $asset->status_penggunaan);
        $this->assertNull($asset->keterangan_penggunaan);
    }

    public function test_asset_has_sedang_digunakan_status_when_active_loan_exists(): void
    {
        $asset = $this->createAsset();
        $user = User::factory()->create(['name' => 'Ahmad Dahlan']);

        PeminjamanAset::create([
            'asset_id' => $asset->id,
            'peminjam_id' => $user->id,
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-15',
            'status' => 'Sedang Digunakan',
            'keperluan' => 'Seminar Nasional',
        ]);

        $asset->refresh();

        $this->assertNotNull($asset->peminjamanAktif);
        $this->assertEquals('Sedang Digunakan', $asset->status_penggunaan);
        $this->assertStringContainsString('Ahmad Dahlan', (string) $asset->keterangan_penggunaan);
        $this->assertStringContainsString('10/11/2026 s/d 15/11/2026', (string) $asset->keterangan_penggunaan);
    }

    public function test_asset_status_returns_to_tersedia_after_loan_returned(): void
    {
        $asset = $this->createAsset();
        $peminjaman = PeminjamanAset::create([
            'asset_id' => $asset->id,
            'nama_peminjam' => 'Dosen Tamu',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-12',
            'status' => 'Sedang Digunakan',
        ]);

        $peminjaman->kembalikan();
        $asset->refresh();

        $this->assertNull($asset->peminjamanAktif);
        $this->assertEquals('Tersedia', $asset->status_penggunaan);
        $this->assertNull($asset->keterangan_penggunaan);
    }
}
