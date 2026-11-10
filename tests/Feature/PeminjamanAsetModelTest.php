<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\KategoriAset;
use App\Models\LokasiAset;
use App\Models\PeminjamanAset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeminjamanAsetModelTest extends TestCase
{
    use RefreshDatabase;

    private function createAsset(): Asset
    {
        $kategori = KategoriAset::create(['kode_kategori' => 'KAT1', 'nama_kategori' => 'Elektronik', 'is_aktif' => true]);
        $lokasi = LokasiAset::create(['kode_lokasi' => 'LOK1', 'nama_lokasi' => 'Ruang 101', 'is_aktif' => true]);

        return Asset::create([
            'kode_aset' => 'AST-TEST-001',
            'nama_aset' => 'Laptop Lenovo',
            'kategori_id' => $kategori->id,
            'lokasi_id' => $lokasi->id,
            'tanggal_beli' => now(),
            'status' => 'Baik',
        ]);
    }

    public function test_can_create_peminjaman_aset_with_registered_user(): void
    {
        $asset = $this->createAsset();
        $user = User::factory()->create(['name' => 'John Doe']);
        $admin = User::factory()->create(['name' => 'Admin']);

        $peminjaman = PeminjamanAset::create([
            'asset_id' => $asset->id,
            'peminjam_id' => $user->id,
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-15',
            'status' => 'Sedang Digunakan',
            'keperluan' => 'Praktikum Lapangan',
            'created_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('peminjaman_aset', [
            'id' => $peminjaman->id,
            'status' => 'Sedang Digunakan',
            'peminjam_id' => $user->id,
        ]);

        $this->assertEquals('John Doe', $peminjaman->nama_peminjam_tampil);
        $this->assertEquals($asset->id, $peminjaman->asset->id);
        $this->assertEquals($user->id, $peminjaman->peminjam->id);
        $this->assertEquals($admin->id, $peminjaman->createdBy->id);
    }

    public function test_can_create_peminjaman_aset_with_manual_name_for_guest(): void
    {
        $asset = $this->createAsset();

        $peminjaman = PeminjamanAset::create([
            'asset_id' => $asset->id,
            'peminjam_id' => null,
            'nama_peminjam' => 'Budi Santoso (Tamu)',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-12',
            'status' => 'Sedang Digunakan',
            'keperluan' => 'Presentasi Vendor',
        ]);

        $this->assertDatabaseHas('peminjaman_aset', [
            'id' => $peminjaman->id,
            'nama_peminjam' => 'Budi Santoso (Tamu)',
        ]);

        $this->assertEquals('Budi Santoso (Tamu)', $peminjaman->nama_peminjam_tampil);
        $this->assertNull($peminjaman->peminjam);
    }

    public function test_kembalikan_method_updates_status_and_return_date(): void
    {
        $asset = $this->createAsset();
        $user = User::factory()->create(['name' => 'Jane Doe']);

        $peminjaman = PeminjamanAset::create([
            'asset_id' => $asset->id,
            'peminjam_id' => $user->id,
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-15',
            'status' => 'Sedang Digunakan',
        ]);

        $peminjaman->kembalikan(catatan: 'Aset dikembalikan dalam keadaan baik', tanggalKembali: '2026-11-14');

        $peminjaman->refresh();
        $this->assertEquals('Sudah Dikembalikan', $peminjaman->status);
        $this->assertEquals('2026-11-14', $peminjaman->tanggal_kembali->format('Y-m-d'));
        $this->assertStringContainsString('Aset dikembalikan dalam keadaan baik', (string) $peminjaman->catatan);
    }
}
