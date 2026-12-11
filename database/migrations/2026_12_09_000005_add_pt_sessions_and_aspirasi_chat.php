<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_sesi', function (Blueprint $table) {
            $table->unsignedSmallInteger('jumlah_sesi')->default(1)->after('jam_mulai');
            $table->timestamp('sesi_selesai_pada')->nullable()->after('dikonfirmasi_pada');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengajuan_sesi MODIFY COLUMN status ENUM('menunggu_konfirmasi','menunggu_pembayaran','sukses','selesai','pending','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu_konfirmasi'");
        }

        Schema::table('aspirasi', function (Blueprint $table) {
            $table->timestamp('sesi_selesai_pada')->nullable()->after('ditanggapi_pada');
        });

        Schema::create('aspirasi_pesan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aspirasi_id')->constrained('aspirasi')->cascadeOnDelete();
            $table->enum('pengirim_role', ['admin', 'trainer', 'member']);
            $table->unsignedBigInteger('pengirim_id');
            $table->string('nama_pengirim', 100);
            $table->text('pesan');
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['aspirasi_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aspirasi_pesan');

        Schema::table('aspirasi', function (Blueprint $table) {
            $table->dropColumn('sesi_selesai_pada');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengajuan_sesi MODIFY COLUMN status ENUM('menunggu_konfirmasi','menunggu_pembayaran','sukses','pending','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu_konfirmasi'");
        }

        Schema::table('pengajuan_sesi', function (Blueprint $table) {
            $table->dropColumn(['jumlah_sesi', 'sesi_selesai_pada']);
        });
    }
};
