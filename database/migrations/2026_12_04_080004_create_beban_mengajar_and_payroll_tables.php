<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beban_mengajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->string('tahun_akademik', 20)->index();
            $table->enum('semester', ['gasal', 'genap', 'pendek'])->index();
            $table->string('kode_mk', 30);
            $table->string('nama_mk', 150);
            $table->integer('sks');
            $table->string('kelas', 20);
            $table->enum('status_verifikasi', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu')->index();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();
        });

        Schema::create('komponen_gaji', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama', 150);
            $table->enum('jenis', ['pendapatan', 'potongan'])->index();
            $table->enum('kategori', [
                'gaji_pokok',
                'tunjangan_jabatan',
                'tunjangan_presensi',
                'honor_sks',
                'tunjangan_lain',
                'potongan_terlambat',
                'potongan_alpa',
                'potongan_lain',
            ])->index();
            $table->string('golongan', 20)->nullable();
            $table->enum('status_kepegawaian', ['tetap', 'tidak_tetap', 'kontrak'])->nullable();
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->decimal('nominal', 15, 2)->default(0);
            $table->enum('satuan', ['tetap', 'per_hari', 'per_sks', 'per_kejadian', 'persen'])->default('tetap');
            $table->boolean('is_aktif')->default(true);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('penggajian', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->enum('status', ['draft', 'locked', 'released'])->default('draft')->index();
            $table->integer('total_pegawai')->default(0);
            $table->decimal('total_anggaran', 18, 2)->default(0);
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['bulan', 'tahun']);
        });

        Schema::create('slip_gaji', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penggajian_id')->constrained('penggajian')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->string('nip_snapshot', 30);
            $table->string('nama_snapshot', 150);
            $table->string('unit_snapshot', 150);
            $table->string('jabatan_snapshot', 200);
            $table->enum('tipe_pegawai_snapshot', ['dosen', 'tendik']);
            $table->integer('hari_hadir')->default(0);
            $table->integer('jumlah_terlambat')->default(0);
            $table->integer('jumlah_alpa')->default(0);
            $table->integer('total_sks')->default(0);
            $table->decimal('gaji_pokok', 15, 2)->default(0);
            $table->decimal('tunjangan_jabatan', 15, 2)->default(0);
            $table->decimal('tunjangan_presensi', 15, 2)->default(0);
            $table->decimal('honor_sks', 15, 2)->default(0);
            $table->decimal('tunjangan_lain', 15, 2)->default(0);
            $table->decimal('total_potongan', 15, 2)->default(0);
            $table->decimal('total_diterima', 15, 2)->default(0);
            $table->json('rincian_json')->nullable();
            $table->timestamps();

            $table->unique(['penggajian_id', 'pegawai_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slip_gaji');
        Schema::dropIfExists('penggajian');
        Schema::dropIfExists('komponen_gaji');
        Schema::dropIfExists('beban_mengajar');
    }
};
