<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lowongans', function (Blueprint $table) {
            if (! Schema::hasColumn('lowongans', 'is_job_fair_bridge')) {
                $table->boolean('is_job_fair_bridge')->default(false)->after('sumber');
            }
        });

        if (Schema::hasTable('job_fair_companies') && Schema::hasColumn('lowongans', 'is_job_fair_bridge')) {
            $bridgeIds = DB::table('job_fair_companies')
                ->whereNotNull('lowongan_id')
                ->pluck('lowongan_id')
                ->all();

            if (! empty($bridgeIds)) {
                DB::table('lowongans')
                    ->whereIn('id', $bridgeIds)
                    ->where('deskripsi', 'like', 'Lowongan rekrutmen stan perusahaan pada agenda %')
                    ->update(['is_job_fair_bridge' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('lowongans', function (Blueprint $table) {
            if (Schema::hasColumn('lowongans', 'is_job_fair_bridge')) {
                $table->dropColumn('is_job_fair_bridge');
            }
        });
    }
};
