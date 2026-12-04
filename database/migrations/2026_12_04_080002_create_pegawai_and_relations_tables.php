<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nip', 30)->unique()->index();
            $table->string('nidn', 30)->nullable()->unique()->index();
            $table->string('nama_lengkap', 150)->index();
            $table->string('gelar_depan', 40)->nullable();
            $table->string('gelar_belakang', 60)->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->default('L');
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat')->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->string('email_institusi', 150)->nullable();
            $table->string('foto_path')->nullable();
            $table->enum('tipe_pegawai', ['dosen', 'tendik'])->index();
            $table->enum('status_kepegawaian', ['tetap', 'tidak_tetap', 'kontrak'])->default('tetap')->index();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja');
            $table->foreignId('atasan_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->string('golongan', 20)->nullable();
            $table->string('pangkat', 60)->nullable();
            $table->string('no_rekening', 50)->nullable();
            $table->string('nama_bank', 60)->nullable();
            $table->date('tanggal_masuk');
            $table->boolean('is_aktif')->default(true)->index();
            $table->timestamps();
        });

        // Mendukung rangkap jabatan (struktural & fungsional)
        Schema::create('pegawai_jabatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->foreignId('jabatan_id')->constrained('jabatan')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->boolean('is_utama')->default(false);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('riwayat_jabatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatan')->nullOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->enum('jenis_perubahan', ['pengangkatan', 'mutasi', 'promosi', 'rangkap', 'pemberhentian']);
            $table->string('jabatan_nama', 150);
            $table->string('unit_nama', 150);
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_efektif');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('kontrak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->string('nomor_kontrak', 100);
            $table->string('jenis_kontrak', 80)->default('PKWT');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->index();
            $table->enum('status', ['aktif', 'selesai', 'diperpanjang'])->default('aktif')->index();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontrak');
        Schema::dropIfExists('riwayat_jabatan');
        Schema::dropIfExists('pegawai_jabatan');
        Schema::dropIfExists('pegawai');
    }
};
