<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetStatusLog;
use App\Models\KategoriAset;
use App\Models\LokasiAset;
use App\Models\MaintenanceLog;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    public function run(): void
    {
        // Kategori
        $categories = [
            ['kode_kategori' => 'ELK', 'nama_kategori' => 'Elektronik',         'deskripsi' => 'Perangkat elektronik seperti komputer, laptop, printer'],
            ['kode_kategori' => 'FRN', 'nama_kategori' => 'Furnitur',            'deskripsi' => 'Meja, kursi, lemari, dan perabot kantor'],
            ['kode_kategori' => 'KND', 'nama_kategori' => 'Kendaraan',           'deskripsi' => 'Kendaraan operasional kantor'],
            ['kode_kategori' => 'NJW', 'nama_kategori' => 'Peralatan Jaringan',  'deskripsi' => 'Router, switch, server, akses poin'],
            ['kode_kategori' => 'ATK', 'nama_kategori' => 'Alat & Mesin',        'deskripsi' => 'Mesin fotokopi, AC, dan peralatan berat'],
        ];
        foreach ($categories as $cat) {
            KategoriAset::firstOrCreate(['kode_kategori' => $cat['kode_kategori']], $cat);
        }

        // Lokasi
        $locations = [
            ['kode_lokasi' => 'GDA-L1-R01', 'nama_lokasi' => 'Ruang Kepala IT',     'gedung' => 'Gedung A', 'lantai' => 'Lantai 1', 'ruangan' => 'R.01'],
            ['kode_lokasi' => 'GDA-L1-R02', 'nama_lokasi' => 'Ruang Staff IT',      'gedung' => 'Gedung A', 'lantai' => 'Lantai 1', 'ruangan' => 'R.02'],
            ['kode_lokasi' => 'GDA-L2-R10', 'nama_lokasi' => 'Ruang Server',        'gedung' => 'Gedung A', 'lantai' => 'Lantai 2', 'ruangan' => 'R.10'],
            ['kode_lokasi' => 'GDB-L1-R01', 'nama_lokasi' => 'Ruang Keuangan',      'gedung' => 'Gedung B', 'lantai' => 'Lantai 1', 'ruangan' => 'R.01'],
            ['kode_lokasi' => 'GDB-L2-R05', 'nama_lokasi' => 'Ruang Rapat Utama',  'gedung' => 'Gedung B', 'lantai' => 'Lantai 2', 'ruangan' => 'R.05'],
            ['kode_lokasi' => 'GDC-L1-GDG', 'nama_lokasi' => 'Gudang Umum',        'gedung' => 'Gedung C', 'lantai' => 'Lantai 1', 'ruangan' => 'Gudang'],
        ];
        foreach ($locations as $loc) {
            LokasiAset::firstOrCreate(['kode_lokasi' => $loc['kode_lokasi']], $loc);
        }

        $admin = User::where('email', 'admin@kp.ac.id')->first();
        $satkerIjkId = Satker::where('kode_satker', 'UPT-IJK')->value('id');
        $satkerBpkId = Satker::where('kode_satker', 'BPK')->value('id');
        $satkerBupId = Satker::where('kode_satker', 'BUP')->value('id');

        // Sample Assets
        $assets = [
            [
                'kode_aset' => 'AST-2022-001', 'nama_aset' => 'Laptop Dell Inspiron 15',
                'kategori_id' => KategoriAset::where('kode_kategori', 'ELK')->first()->id,
                'lokasi_id' => LokasiAset::where('kode_lokasi', 'GDA-L1-R01')->first()->id,
                'satker_id' => $satkerIjkId,
                'merk' => 'Dell', 'model' => 'Inspiron 15 3000', 'nomor_seri' => 'DL2022-X1234',
                'tanggal_beli' => '2022-03-15', 'harga_beli' => 8500000, 'supplier' => 'PT. Maju Jaya Tech',
                'nilai_sisa' => 1000000, 'umur_ekonomis' => 4, 'status' => 'Baik',
                'deskripsi' => 'Laptop operasional kepala IT',
            ],
            [
                'kode_aset' => 'AST-2021-002', 'nama_aset' => 'Printer HP LaserJet Pro',
                'kategori_id' => KategoriAset::where('kode_kategori', 'ELK')->first()->id,
                'lokasi_id' => LokasiAset::where('kode_lokasi', 'GDA-L1-R02')->first()->id,
                'satker_id' => $satkerIjkId,
                'merk' => 'HP', 'model' => 'LaserJet Pro M404dn', 'nomor_seri' => 'HP2021-P5678',
                'tanggal_beli' => '2021-07-20', 'harga_beli' => 4200000, 'supplier' => 'CV. Sukses Abadi',
                'nilai_sisa' => 500000, 'umur_ekonomis' => 5, 'status' => 'Rusak',
                'deskripsi' => 'Printer kantor lantai 1 — toner habis, roller macet',
            ],
            [
                'kode_aset' => 'AST-2023-003', 'nama_aset' => 'Server Dell PowerEdge R440',
                'kategori_id' => KategoriAset::where('kode_kategori', 'NJW')->first()->id,
                'lokasi_id' => LokasiAset::where('kode_lokasi', 'GDA-L2-R10')->first()->id,
                'satker_id' => $satkerIjkId,
                'merk' => 'Dell', 'model' => 'PowerEdge R440', 'nomor_seri' => 'SRV2023-0091',
                'tanggal_beli' => '2023-01-10', 'harga_beli' => 45000000, 'supplier' => 'PT. Tech Solution Indo',
                'nilai_sisa' => 10000000, 'umur_ekonomis' => 5, 'status' => 'Baik',
                'deskripsi' => 'Server utama aplikasi kampus',
            ],
            [
                'kode_aset' => 'AST-2020-004', 'nama_aset' => 'Meja Kerja Pimpinan',
                'kategori_id' => KategoriAset::where('kode_kategori', 'FRN')->first()->id,
                'lokasi_id' => LokasiAset::where('kode_lokasi', 'GDA-L1-R01')->first()->id,
                'satker_id' => $satkerBpkId,
                'merk' => 'Felixia', 'model' => 'Executive Desk L-Shape',
                'tanggal_beli' => '2020-05-01', 'harga_beli' => 3500000, 'supplier' => 'Toko Furnitur Indah',
                'nilai_sisa' => 500000, 'umur_ekonomis' => 10, 'status' => 'Baik',
                'deskripsi' => 'Meja kerja berbentuk L untuk kepala IT',
            ],
            [
                'kode_aset' => 'AST-2022-005', 'nama_aset' => 'AC Split Daikin 1.5 PK',
                'kategori_id' => KategoriAset::where('kode_kategori', 'ATK')->first()->id,
                'lokasi_id' => LokasiAset::where('kode_lokasi', 'GDB-L2-R05')->first()->id,
                'satker_id' => $satkerBupId,
                'merk' => 'Daikin', 'model' => 'FTKC35SVM4', 'nomor_seri' => 'AC2022-0123',
                'tanggal_beli' => '2022-08-12', 'harga_beli' => 5800000, 'supplier' => 'Toko Elektronik Murah',
                'nilai_sisa' => 1000000, 'umur_ekonomis' => 8, 'status' => 'Diperbaiki',
                'deskripsi' => 'AC ruang rapat — sedang service rutin',
            ],
            [
                'kode_aset' => 'AST-2019-006', 'nama_aset' => 'Proyektor Epson EB-X51',
                'kategori_id' => KategoriAset::where('kode_kategori', 'ELK')->first()->id,
                'lokasi_id' => LokasiAset::where('kode_lokasi', 'GDC-L1-GDG')->first()->id,
                'satker_id' => $satkerBupId,
                'merk' => 'Epson', 'model' => 'EB-X51', 'nomor_seri' => 'PRJ2019-X007',
                'tanggal_beli' => '2019-09-05', 'harga_beli' => 6500000, 'supplier' => 'CV. Mitra Elektronik',
                'nilai_sisa' => 0, 'umur_ekonomis' => 5, 'status' => 'Hilang',
                'deskripsi' => 'Proyektor hilang saat event kampus',
            ],
        ];

        foreach ($assets as $assetData) {
            $asset = Asset::firstOrCreate(['kode_aset' => $assetData['kode_aset']], $assetData);

            // Log status awal
            if ($asset->wasRecentlyCreated) {
                AssetStatusLog::create([
                    'asset_id' => $asset->id,
                    'status_lama' => null,
                    'status_baru' => $asset->status,
                    'lokasi_baru_id' => $asset->lokasi_id,
                    'catatan' => 'Aset didaftarkan pertama kali (data seeder)',
                    'changed_by' => $admin?->id,
                    'changed_at' => now()->subMonths(rand(1, 24)),
                ]);
            }
        }

        // Maintenance Logs
        $printer = Asset::where('kode_aset', 'AST-2021-002')->first();
        $ac = Asset::where('kode_aset', 'AST-2022-005')->first();
        $server = Asset::where('kode_aset', 'AST-2023-003')->first();
        $teknisi = User::where('email', 'teknisi@kp.ac.id')->first();

        if ($printer) {
            MaintenanceLog::firstOrCreate(['asset_id' => $printer->id, 'no_invoice' => 'INV-2024-001'], [
                'tanggal_servis' => '2024-06-10',
                'tanggal_selesai' => null,
                'nama_teknisi' => 'Budi Teknisi',
                'vendor' => 'CV. Printer Service Center',
                'deskripsi_kerusakan' => 'Toner habis, roller macet dan tidak bisa menarik kertas',
                'tindakan' => null,
                'biaya' => 850000,
                'jenis_maintenance' => 'Korektif',
                'status_hasil' => 'Pending',
                'catatan' => 'Menunggu spare part roller baru',
                'created_by' => $teknisi?->id,
            ]);
        }

        if ($ac) {
            MaintenanceLog::firstOrCreate(['asset_id' => $ac->id, 'no_invoice' => 'INV-2024-002'], [
                'tanggal_servis' => '2024-10-01',
                'tanggal_selesai' => null,
                'nama_teknisi' => 'Ahmad Service AC',
                'vendor' => 'CV. Daikin Service',
                'deskripsi_kerusakan' => 'AC tidak dingin, freon habis, filter kotor',
                'tindakan' => 'Sedang isi ulang freon dan cuci filter',
                'biaya' => 450000,
                'jenis_maintenance' => 'Preventif',
                'status_hasil' => 'Proses',
                'catatan' => 'Estimasi selesai 2 hari',
                'created_by' => $teknisi?->id,
            ]);
        }

        if ($server) {
            MaintenanceLog::firstOrCreate(['asset_id' => $server->id, 'no_invoice' => 'INV-2024-003'], [
                'tanggal_servis' => '2024-09-15',
                'tanggal_selesai' => '2024-09-15',
                'nama_teknisi' => 'Budi Teknisi',
                'vendor' => null,
                'deskripsi_kerusakan' => 'Maintenance rutin bulanan — cek hardware dan update sistem',
                'tindakan' => 'Pembersihan debu, update firmware, cek RAID',
                'biaya' => 0,
                'jenis_maintenance' => 'Preventif',
                'status_hasil' => 'Selesai',
                'catatan' => 'Semua komponen dalam kondisi baik',
                'created_by' => $teknisi?->id,
            ]);
        }

        $this->command->info('Assets, Locations, Categories, and Maintenance Logs seeded!');
    }
}
