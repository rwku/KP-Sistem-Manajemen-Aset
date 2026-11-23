<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->decimal('persen_depresiasi_tahunan', 5, 2)->nullable()->after('umur_ekonomis');
            $table->json('penyesuaian_depresiasi')->nullable()->after('persen_depresiasi_tahunan');
            $table->text('catatan_depresiasi')->nullable()->after('penyesuaian_depresiasi');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn([
                'persen_depresiasi_tahunan',
                'penyesuaian_depresiasi',
                'catatan_depresiasi',
            ]);
        });
    }
};
