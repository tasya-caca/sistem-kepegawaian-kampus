<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pribadi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul', 150);
            $table->text('catatan')->nullable();
            $table->dateTime('waktu_mulai');
            $table->timestamp('diingatkan_pada')->nullable();
            $table->timestamps();

            $table->index(['diingatkan_pada', 'waktu_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pribadi');
    }
};
