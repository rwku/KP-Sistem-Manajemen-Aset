<?php

namespace App\Support;

class PermissionCatalog
{
    /**
     * Daftar seluruh permission dikelompokkan per modul.
     *
     * @return array<string, array<string, string>>
     */
    public static function grouped(): array
    {
        return [
            'Aset & Depresiasi' => [
                'aset.view' => 'Lihat Data Aset & Depresiasi',
                'aset.create' => 'Tambah Data Aset',
                'aset.update' => 'Ubah Data & Status Aset',
                'aset.delete' => 'Hapus Data Aset',
                'aset.adjust_depreciation' => 'Sesuaikan / Reset Depresiasi Manual',
                'aset.export' => 'Ekspor Laporan Aset (PDF & Excel)',
            ],
            'Peminjaman Aset' => [
                'peminjaman.view' => 'Lihat Data Peminjaman',
                'peminjaman.create' => 'Catat Peminjaman Aset',
                'peminjaman.update' => 'Ubah / Kembalikan Peminjaman',
                'peminjaman.delete' => 'Hapus Data Peminjaman',
            ],
            'Maintenance' => [
                'maintenance.view' => 'Lihat Log Maintenance',
                'maintenance.create' => 'Tambah Log Maintenance',
                'maintenance.update' => 'Ubah Log Maintenance',
                'maintenance.delete' => 'Hapus Log Maintenance',
            ],
            'Master Data' => [
                'master.kategori.manage' => 'Kelola Kategori Aset',
                'master.lokasi.manage' => 'Kelola Lokasi Aset',
            ],
            'Pengguna & Akses' => [
                'akses.user.manage' => 'Kelola Pengguna & Penugasan Role User',
                'akses.karyawan.manage' => 'Kelola Data Karyawan',
                'akses.satker.manage' => 'Kelola Master Satker / Unit',
                'akses.role.manage' => 'Kelola Role Manager & Hak Akses',
            ],
        ];
    }

    /**
     * Daftar datar [permission_key => label].
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        $flat = [];
        foreach (static::grouped() as $permissions) {
            foreach ($permissions as $key => $label) {
                $flat[$key] = $label;
            }
        }

        return $flat;
    }

    /**
     * Daftar seluruh permission keys saja.
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(static::all());
    }
}
