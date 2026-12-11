<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_jadwal_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_id')->constrained('paket')->cascadeOnDelete();
            $table->foreignId('jadwal_kelas_id')->constrained('jadwal_kelas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['paket_id', 'jadwal_kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paket_jadwal_kelas');
    }
};
