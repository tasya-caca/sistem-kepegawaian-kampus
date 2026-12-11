<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            $table->enum('status_pulang', ['normal', 'pulang_cepat', 'lembur'])->nullable()->after('menit_terlambat');
            $table->integer('menit_pulang_cepat')->default(0)->after('status_pulang');
            $table->integer('menit_lembur')->default(0)->after('menit_pulang_cepat');
            $table->text('catatan_pulang')->nullable()->after('menit_lembur');
        });
    }

    public function down(): void
    {
        Schema::table('presensi', function (Blueprint $table) {
            $table->dropColumn([
                'status_pulang',
                'menit_pulang_cepat',
                'menit_lembur',
                'catatan_pulang',
            ]);
        });
    }
};
