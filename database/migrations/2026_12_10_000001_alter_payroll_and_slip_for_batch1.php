<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penggajian', function (Blueprint $table) {
            $table->decimal('total_anggaran', 15, 0)->default(0)->change();
            $table->json('skipped_pegawai_json')->nullable()->after('total_anggaran');
            $table->boolean('konfirmasi_parsial')->default(false)->after('skipped_pegawai_json');
            $table->text('alasan_buka_kunci')->nullable()->after('released_at');
            $table->timestamp('unlocked_at')->nullable()->after('alasan_buka_kunci');
            $table->foreignId('unlocked_by')->nullable()->after('unlocked_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('slip_gaji', function (Blueprint $table) {
            $table->decimal('gaji_pokok', 15, 0)->default(0)->change();
            $table->decimal('tunjangan_jabatan', 15, 0)->default(0)->change();
            $table->decimal('tunjangan_presensi', 15, 0)->default(0)->change();
            $table->decimal('honor_sks', 15, 0)->default(0)->change();
            $table->decimal('tunjangan_lain', 15, 0)->default(0)->change();
            $table->decimal('total_potongan', 15, 0)->default(0)->change();
            $table->decimal('total_diterima', 15, 0)->default(0)->change();
            $table->boolean('potongan_melebihi_pendapatan')->default(false)->after('total_diterima');
        });
    }

    public function down(): void
    {
        Schema::table('slip_gaji', function (Blueprint $table) {
            $table->dropColumn('potongan_melebihi_pendapatan');
            $table->decimal('gaji_pokok', 15, 2)->default(0)->change();
            $table->decimal('tunjangan_jabatan', 15, 2)->default(0)->change();
            $table->decimal('tunjangan_presensi', 15, 2)->default(0)->change();
            $table->decimal('honor_sks', 15, 2)->default(0)->change();
            $table->decimal('tunjangan_lain', 15, 2)->default(0)->change();
            $table->decimal('total_potongan', 15, 2)->default(0)->change();
            $table->decimal('total_diterima', 15, 2)->default(0)->change();
        });

        Schema::table('penggajian', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unlocked_by');
            $table->dropColumn([
                'skipped_pegawai_json',
                'konfirmasi_parsial',
                'alasan_buka_kunci',
                'unlocked_at',
            ]);
            $table->decimal('total_anggaran', 18, 2)->default(0)->change();
        });
    }
};
