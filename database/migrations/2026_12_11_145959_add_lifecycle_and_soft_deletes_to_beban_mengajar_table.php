<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beban_mengajar', function (Blueprint $table) {
            $table->enum('skema_pengampuan', ['penuh', 'paruh_1', 'paruh_2', 'team_teaching'])
                ->default('penuh')
                ->after('kelas');
            $table->date('tanggal_mulai')->nullable()->after('skema_pengampuan');
            $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
            $table->timestamp('diverifikasi_pada')->nullable()->after('diverifikasi_oleh');
            $table->foreignId('dihentikan_oleh')->nullable()->after('catatan_verifikasi')->constrained('users')->nullOnDelete();
            $table->text('catatan_penghentian')->nullable()->after('dihentikan_oleh');
            $table->text('alasan_hapus')->nullable()->after('catatan_penghentian');
            $table->unsignedTinyInteger('slot_aktif')->nullable()->default(1)->after('alasan_hapus');
            $table->softDeletes();
        });

        DB::table('beban_mengajar')
            ->whereIn('status_verifikasi', ['disetujui', 'ditolak'])
            ->whereNull('diverifikasi_pada')
            ->update(['diverifikasi_pada' => DB::raw('updated_at')]);

        Schema::table('beban_mengajar', function (Blueprint $table) {
            $table->unique(
                ['pegawai_id', 'tahun_akademik', 'semester', 'kode_mk', 'kelas', 'slot_aktif'],
                'beban_mengajar_unique_mk_kelas_aktif'
            );
            $table->dropUnique('beban_mengajar_unique_mk_kelas');
        });
    }

    public function down(): void
    {
        Schema::table('beban_mengajar', function (Blueprint $table) {
            $table->unique(
                ['pegawai_id', 'tahun_akademik', 'semester', 'kode_mk', 'kelas'],
                'beban_mengajar_unique_mk_kelas'
            );
            $table->dropUnique('beban_mengajar_unique_mk_kelas_aktif');
            $table->dropConstrainedForeignId('dihentikan_oleh');
            $table->dropColumn([
                'skema_pengampuan',
                'tanggal_mulai',
                'tanggal_selesai',
                'diverifikasi_pada',
                'catatan_penghentian',
                'alasan_hapus',
                'slot_aktif',
                'deleted_at',
            ]);
        });
    }
};
