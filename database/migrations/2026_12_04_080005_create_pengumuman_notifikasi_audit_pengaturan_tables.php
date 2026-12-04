<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->text('isi');
            $table->enum('kategori', ['umum', 'akademik', 'sdm', 'keuangan'])->default('umum');
            $table->enum('prioritas', ['normal', 'penting', 'mendesak'])->default('normal');
            $table->date('tanggal_terbit')->index();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->enum('tipe', ['info', 'sukses', 'peringatan', 'bahaya'])->default('info');
            $table->string('url')->nullable();
            $table->timestamp('dibaca_pada')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 100)->index();
            $table->string('model_type', 150)->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 80)->unique();
            $table->text('nilai')->nullable();
            $table->string('grup', 50)->default('umum');
            $table->string('label', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('jadwal_shift', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->enum('shift', ['pagi', 'siang', 'malam', 'libur'])->default('pagi');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('lokasi_pos', 120)->nullable();
            $table->timestamps();

            $table->unique(['pegawai_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_shift');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('pengumuman');
    }
};
