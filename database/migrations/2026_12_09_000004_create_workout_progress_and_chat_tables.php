<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('nama_gerakan', 120);
            $table->decimal('beban_kg', 6, 2)->default(0);
            $table->unsignedSmallInteger('jumlah_set')->default(1);
            $table->unsignedSmallInteger('jumlah_reps')->default(1);
            $table->decimal('volume_total', 10, 2)->default(0);
            $table->boolean('is_pr')->default(false);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index(['member_id', 'tanggal']);
            $table->index(['member_id', 'nama_gerakan']);
        });

        Schema::create('progress_berat_badan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('berat_kg', 5, 2);
            $table->decimal('tinggi_cm', 5, 2)->nullable();
            $table->decimal('bmi', 4, 1)->nullable();
            $table->decimal('target_kg', 5, 2)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index(['member_id', 'tanggal']);
        });

        Schema::create('forum_kelas_pesan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('jadwal_kelas')->cascadeOnDelete();
            $table->enum('pengirim_role', ['admin', 'trainer', 'member']);
            $table->unsignedBigInteger('pengirim_id');
            $table->string('nama_pengirim', 100);
            $table->string('username_pengirim', 20);
            $table->text('pesan');
            $table->timestamps();

            $table->index(['jadwal_id', 'id']);
        });

        Schema::create('chat_trainer_pesan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $table->enum('pengirim_role', ['member', 'trainer']);
            $table->unsignedBigInteger('pengirim_id');
            $table->text('pesan');
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'trainer_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_trainer_pesan');
        Schema::dropIfExists('forum_kelas_pesan');
        Schema::dropIfExists('progress_berat_badan');
        Schema::dropIfExists('workout_logs');
    }
};
