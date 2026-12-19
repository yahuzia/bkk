<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_fairs', function (Blueprint $table) {
            $table->string('target_angkatan_mode', 30)->default('semua')->after('terbuka_untuk_umum');
            $table->json('target_tahun_lulus')->nullable()->after('target_angkatan_mode');
            $table->boolean('izinkan_kelas_12')->default(true)->after('target_tahun_lulus');
        });
    }

    public function down(): void
    {
        Schema::table('job_fairs', function (Blueprint $table) {
            $table->dropColumn(['target_angkatan_mode', 'target_tahun_lulus', 'izinkan_kelas_12']);
        });
    }
};
