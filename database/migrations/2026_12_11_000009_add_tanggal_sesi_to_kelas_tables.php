<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_kelas', function (Blueprint $table) {
            $table->date('tanggal')->nullable()->after('hari');
        });

        Schema::table('peserta_kelas', function (Blueprint $table) {
            $table->date('tanggal_sesi')->nullable()->after('jadwal_id');
        });

        Schema::table('forum_kelas_pesan', function (Blueprint $table) {
            $table->date('tanggal_sesi')->nullable()->after('jadwal_id');
        });

        // Backfill tanggal_sesi untuk peserta & pesan lama agar unik dan valid
        $today = now()->toDateString();
        DB::table('peserta_kelas')->whereNull('tanggal_sesi')->update(['tanggal_sesi' => $today]);

        // Tambahkan unique baru (member_id, jadwal_id, tanggal_sesi) terlebih dahulu agar FK member_id tetap punya index
        Schema::table('peserta_kelas', function (Blueprint $table) {
            $table->unique(['member_id', 'jadwal_id', 'tanggal_sesi'], 'peserta_kelas_member_jadwal_tanggal_unique');
            $table->dropUnique('peserta_kelas_member_id_jadwal_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('peserta_kelas', function (Blueprint $table) {
            $table->unique(['member_id', 'jadwal_id']);
            $table->dropUnique('peserta_kelas_member_jadwal_tanggal_unique');
            $table->dropColumn('tanggal_sesi');
        });

        Schema::table('forum_kelas_pesan', function (Blueprint $table) {
            $table->dropColumn('tanggal_sesi');
        });

        Schema::table('jadwal_kelas', function (Blueprint $table) {
            $table->dropColumn('tanggal');
        });
    }
};
