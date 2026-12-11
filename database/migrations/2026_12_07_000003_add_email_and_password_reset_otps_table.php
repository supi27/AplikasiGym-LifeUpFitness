<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['admins', 'trainers', 'members'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'email')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('email', 120)->nullable()->unique()->after('no_hp');
                });
            }
        }

        if (! Schema::hasColumn('pendaftaran_tertunda', 'email')) {
            Schema::table('pendaftaran_tertunda', function (Blueprint $table) {
                $table->string('email', 120)->nullable()->after('no_hp');
            });
        }

        if (! Schema::hasTable('password_reset_otps')) {
            Schema::create('password_reset_otps', function (Blueprint $table) {
                $table->id();
                $table->enum('role', ['admin', 'trainer', 'member']);
                $table->unsignedBigInteger('account_id');
                $table->string('username', 20);
                $table->string('email', 120)->nullable();
                $table->string('no_hp', 20)->nullable();
                $table->string('otp_hash', 255);
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamps();

                $table->index(['role', 'account_id']);
                $table->index('username');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_otps');

        if (Schema::hasColumn('pendaftaran_tertunda', 'email')) {
            Schema::table('pendaftaran_tertunda', function (Blueprint $table) {
                $table->dropColumn('email');
            });
        }

        foreach (['admins', 'trainers', 'members'] as $tableName) {
            if (Schema::hasColumn($tableName, 'email')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropUnique([$table->getTable().'_email_unique']);
                    $table->dropColumn('email');
                });
            }
        }
    }
};
