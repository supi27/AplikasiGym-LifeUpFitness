<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peran_sequences', function (Blueprint $table) {
            $table->enum('role', ['admin', 'trainer', 'member'])->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('paket', function (Blueprint $table) {
            $table->id();
            $table->string('nama_paket', 100);
            $table->decimal('harga', 12, 2);
            $table->unsignedSmallInteger('durasi_hari');
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Tabel khusus Admin (ADM###)
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('username', 15)->unique();
            $table->string('password');
            $table->string('nama_lengkap', 100);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('no_hp', 20);
            $table->string('foto_profil')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        // Tabel khusus Trainer (TR###)
        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->string('username', 15)->unique();
            $table->string('password');
            $table->string('nama_lengkap', 100);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('no_hp', 20);
            $table->string('foto_profil')->nullable();
            $table->string('spesialisasi', 100)->nullable();
            $table->decimal('tarif_sesi', 12, 2)->default(0);
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        // Tabel khusus Member (MR###)
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('username', 15)->unique();
            $table->string('password');
            $table->string('nama_lengkap', 100);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('no_hp', 20);
            $table->string('foto_profil')->nullable();
            $table->foreignId('paket_id')->nullable()->constrained('paket')->nullOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_berakhir');
            $table->enum('status', ['aktif', 'kedaluwarsa'])->default('aktif');
            $table->date('pengingat_h3_dikirim_pada')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('admins')->restrictOnDelete();
            $table->string('judul', 150);
            $table->text('isi');
            $table->date('tanggal_mulai');
            $table->date('tanggal_berakhir');
            $table->enum('status', ['aktif', 'arsip'])->default('aktif')->index();
            $table->timestamps();
        });

        Schema::create('jadwal_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained('trainers')->restrictOnDelete();
            $table->string('nama_kelas', 100);
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedSmallInteger('kapasitas')->nullable();
            $table->decimal('biaya', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('pengajuan_sesi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('trainer_id')->constrained('trainers')->restrictOnDelete();
            $table->date('tanggal_sesi');
            $table->time('jam_mulai');
            $table->text('catatan')->nullable();
            $table->decimal('harga', 12, 2);
            $table->enum('status', [
                'menunggu_konfirmasi',
                'menunggu_pembayaran',
                'sukses',
                'pending',
                'ditolak',
                'dibatalkan',
            ])->default('menunggu_konfirmasi')->index();
            $table->string('alasan_penolakan', 255)->nullable();
            $table->dateTime('dikonfirmasi_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('kode_transaksi', 30)->unique();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->enum('jenis', ['registrasi', 'perpanjangan', 'sesi_trainer', 'kelas'])->index();
            $table->foreignId('paket_id')->nullable()->constrained('paket')->nullOnDelete();
            $table->foreignId('pengajuan_id')->nullable()->constrained('pengajuan_sesi')->restrictOnDelete();
            $table->foreignId('jadwal_id')->nullable()->constrained('jadwal_kelas')->nullOnDelete();
            $table->decimal('nominal', 12, 2);
            $table->string('metode', 20)->default('QRIS');
            $table->enum('status', ['pending', 'berhasil', 'gagal', 'kedaluwarsa'])->default('pending')->index();
            $table->string('order_id', 64)->unique();
            $table->string('gateway_ref', 100)->nullable();
            $table->text('qr_payload')->nullable();
            $table->dateTime('kedaluwarsa_pada')->nullable();
            $table->dateTime('dibayar_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('peserta_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('jadwal_id')->constrained('jadwal_kelas')->cascadeOnDelete();
            $table->foreignId('transaksi_id')->nullable()->constrained('transaksi')->nullOnDelete();
            $table->unique(['member_id', 'jadwal_id']);
            $table->timestamps();
        });

        Schema::create('pendaftaran_tertunda', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 64)->unique();
            $table->string('session_token', 64)->unique();
            $table->string('nama_lengkap', 100);
            $table->string('no_hp', 20);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->foreignId('paket_id')->constrained('paket')->restrictOnDelete();
            $table->string('password_hash');
            $table->decimal('nominal', 12, 2);
            $table->text('qr_payload')->nullable();
            $table->enum('status', ['menunggu', 'berhasil', 'gagal', 'kedaluwarsa'])->default('menunggu')->index();
            $table->string('created_username', 15)->nullable();
            $table->unsignedBigInteger('created_member_id')->nullable();
            $table->dateTime('expires_at');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tentang_kami', function (Blueprint $table) {
            $table->id();
            $table->string('nama_gym', 100);
            $table->text('deskripsi');
            $table->text('alamat');
            $table->string('kontak', 100);
            $table->json('jam_operasional');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tentang_kami');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('pendaftaran_tertunda');
        Schema::dropIfExists('peserta_kelas');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('pengajuan_sesi');
        Schema::dropIfExists('jadwal_kelas');
        Schema::dropIfExists('pengumuman');
        Schema::dropIfExists('members');
        Schema::dropIfExists('trainers');
        Schema::dropIfExists('admins');
        Schema::dropIfExists('paket');
        Schema::dropIfExists('peran_sequences');
    }
};
