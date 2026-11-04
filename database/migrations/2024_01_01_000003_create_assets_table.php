<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('kode_aset', 30)->unique();
            $table->string('nama_aset');
            $table->foreignId('kategori_id')->constrained('kategori_aset')->onDelete('restrict');
            $table->foreignId('lokasi_id')->constrained('lokasi_aset')->onDelete('restrict');
            $table->string('merk')->nullable();
            $table->string('model')->nullable();
            $table->string('nomor_seri')->nullable();
            $table->date('tanggal_beli');
            $table->decimal('harga_beli', 18, 2)->default(0);
            $table->string('supplier')->nullable();
            $table->decimal('nilai_sisa', 18, 2)->default(0);
            $table->integer('umur_ekonomis')->default(5)->comment('tahun');
            $table->enum('status', ['Baik', 'Rusak', 'Hilang', 'Diperbaiki', 'Dihapuskan'])->default('Baik');
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();
            $table->string('qr_code_path')->nullable();
            $table->string('dokumen_pembelian')->nullable();
            $table->foreignId('pengguna_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
