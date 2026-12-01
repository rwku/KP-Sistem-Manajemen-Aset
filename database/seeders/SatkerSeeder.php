<?php

namespace Database\Seeders;

use App\Models\Satker;
use Illuminate\Database\Seeder;

class SatkerSeeder extends Seeder
{
    public function run(): void
    {
        $satkers = [
            [
                'kode_satker' => 'REK',
                'nama_satker' => 'Rektorat & Pimpinan Universitas',
                'jenis_satker' => 'Pimpinan',
                'deskripsi' => 'Unsur pimpinan universitas (Rektor dan Wakil Rektor I, II, III).',
                'is_active' => true,
            ],
            [
                'kode_satker' => 'UPT-IJK',
                'nama_satker' => 'UPT Infrastruktur dan Jaringan Komputer',
                'jenis_satker' => 'UPT',
                'deskripsi' => 'Pengelola infrastruktur TI, server, jaringan komputer, dan aset digital kampus.',
                'is_active' => true,
            ],
            [
                'kode_satker' => 'BPK',
                'nama_satker' => 'Biro Perencanaan dan Keuangan',
                'jenis_satker' => 'Biro',
                'deskripsi' => 'Pengelola perencanaan anggaran, depresiasi, nilai buku, dan pelaporan keuangan aset.',
                'is_active' => true,
            ],
            [
                'kode_satker' => 'BUP',
                'nama_satker' => 'Biro Umum dan Pengadaan',
                'jenis_satker' => 'Biro',
                'deskripsi' => 'Pengelola logistik, pengadaan barang, sarana prasarana, dan inventaris umum.',
                'is_active' => true,
            ],
            [
                'kode_satker' => 'FT',
                'nama_satker' => 'Fakultas Teknik',
                'jenis_satker' => 'Fakultas',
                'deskripsi' => 'Satuan kerja akademik Fakultas Teknik beserta laboratorium terkait.',
                'is_active' => true,
            ],
            [
                'kode_satker' => 'PERPUS',
                'nama_satker' => 'UPT Perpustakaan',
                'jenis_satker' => 'UPT',
                'deskripsi' => 'Unit layanan perpustakaan dan sarana baca kampus.',
                'is_active' => true,
            ],
        ];

        foreach ($satkers as $data) {
            Satker::updateOrCreate(
                ['kode_satker' => $data['kode_satker']],
                $data
            );
        }

        $this->command?->info('Satkers UNSADA seeded: REK, UPT-IJK, BPK, BUP, FT, PERPUS');
    }
}
