<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja')->cascadeOnDelete();
            $table->string('kode_mk', 30)->unique();
            $table->string('nama_mk', 150);
            $table->unsignedTinyInteger('sks');
            $table->enum('semester_rekomendasi', ['gasal', 'genap', 'fleksibel'])->default('fleksibel');
            $table->boolean('is_aktif')->default(true)->index();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('beban_mengajar', function (Blueprint $table) {
            $table->foreignId('mata_kuliah_id')
                ->nullable()
                ->after('pegawai_id')
                ->constrained('mata_kuliah')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('beban_mengajar', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mata_kuliah_id');
        });

        Schema::dropIfExists('mata_kuliah');
    }
};
