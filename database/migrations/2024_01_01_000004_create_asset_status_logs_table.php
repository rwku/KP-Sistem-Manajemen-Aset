<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');
            $table->enum('status_lama', ['Baik', 'Rusak', 'Hilang', 'Diperbaiki', 'Dihapuskan'])->nullable();
            $table->enum('status_baru', ['Baik', 'Rusak', 'Hilang', 'Diperbaiki', 'Dihapuskan']);
            $table->foreignId('lokasi_lama_id')->nullable()->constrained('lokasi_aset')->onDelete('set null');
            $table->foreignId('lokasi_baru_id')->nullable()->constrained('lokasi_aset')->onDelete('set null');
            $table->text('catatan')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_status_logs');
    }
};
