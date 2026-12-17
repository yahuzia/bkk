<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_fair_companies', function (Blueprint $table) {
            if (! Schema::hasColumn('job_fair_companies', 'butuh_ruang_interview')) {
                $table->boolean('butuh_ruang_interview')->default(false)->after('booth_kode');
            }
            if (! Schema::hasColumn('job_fair_companies', 'ruang_interview')) {
                $table->string('ruang_interview', 60)->nullable()->after('butuh_ruang_interview');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_fair_companies', function (Blueprint $table) {
            foreach (['butuh_ruang_interview', 'ruang_interview'] as $col) {
                if (Schema::hasColumn('job_fair_companies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
