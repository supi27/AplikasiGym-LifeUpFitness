<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aspirasi', function (Blueprint $table) {
            $table->id();
            $table->enum('pengirim_role', ['member', 'trainer']);
            $table->unsignedBigInteger('pengirim_id');
            $table->string('nama_pengirim', 100);
            $table->string('username_pengirim', 15);
            $table->boolean('is_anonymous')->default(false);
            $table->enum('kategori', ['kritik', 'saran', 'pengaduan'])->index();
            $table->string('subjek', 150);
            $table->text('isi');
            $table->enum('status', ['baru', 'dibaca', 'ditindaklanjuti'])->default('baru')->index();
            $table->text('tanggapan_admin')->nullable();
            $table->dateTime('ditanggapi_pada')->nullable();
            $table->timestamps();

            $table->index(['pengirim_role', 'pengirim_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aspirasi');
    }
};
