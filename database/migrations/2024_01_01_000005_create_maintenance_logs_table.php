<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');
            $table->date('tanggal_servis');
            $table->date('tanggal_selesai')->nullable();
            $table->string('nama_teknisi');
            $table->string('vendor')->nullable();
            $table->text('deskripsi_kerusakan');
            $table->text('tindakan')->nullable();
            $table->decimal('biaya', 18, 2)->default(0);
            $table->string('no_invoice')->nullable();
            $table->enum('jenis_maintenance', ['Preventif', 'Korektif', 'Penggantian Part'])->default('Korektif');
            $table->enum('status_hasil', ['Selesai', 'Pending', 'Gagal', 'Proses'])->default('Pending');
            $table->string('dokumen_servis')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_logs');
    }
};
