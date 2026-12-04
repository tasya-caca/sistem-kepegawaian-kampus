<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150)->index();
            $table->enum('tipe', ['rektorat', 'biro', 'lembaga', 'upt', 'fakultas', 'prodi', 'bagian'])->index();
            $table->enum('jenjang', ['S1', 'S2', 'Profesi'])->nullable();
            $table->text('deskripsi')->nullable();
            $table->integer('urutan')->default(0);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('jabatan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150)->index();
            $table->enum('jenis', ['struktural', 'fungsional'])->index();
            $table->string('golongan', 20)->nullable();
            $table->decimal('tunjangan_default', 15, 2)->default(0);
            $table->integer('level')->default(1);
            $table->boolean('is_pimpinan')->default(false);
            $table->boolean('is_atasan')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jabatan');
        Schema::dropIfExists('unit_kerja');
    }
};
