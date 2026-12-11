<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->string('title', 50)->default('Admin 1')->after('nama_lengkap');
        });

        // Tetapkan ADM001 (atau admin pertama) sebagai Owner, sisanya Admin 1, Admin 2, dst.
        $admins = DB::table('admins')->orderBy('id')->get();
        $ownerAssigned = false;
        $adminSeq = 1;

        foreach ($admins as $adm) {
            if (! $ownerAssigned && ($adm->username === 'ADM001' || $admins->count() === 1)) {
                DB::table('admins')->where('id', $adm->id)->update(['title' => 'Owner']);
                $ownerAssigned = true;
            } else {
                DB::table('admins')->where('id', $adm->id)->update(['title' => 'Admin '.$adminSeq]);
                $adminSeq++;
            }
        }

        if (! $ownerAssigned && $admins->isNotEmpty()) {
            DB::table('admins')->where('id', $admins->first()->id)->update(['title' => 'Owner']);
        }
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }
};
