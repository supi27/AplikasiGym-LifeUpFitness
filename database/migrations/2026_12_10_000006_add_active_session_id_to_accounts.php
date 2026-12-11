<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['admins', 'trainers', 'members'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('active_session_id', 120)->nullable()->after('remember_token');
            });
        }
    }

    public function down(): void
    {
        foreach (['admins', 'trainers', 'members'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('active_session_id');
            });
        }
    }
};
