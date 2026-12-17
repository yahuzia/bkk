<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_fairs', function (Blueprint $table) {
            $table->string('gate_token', 32)->nullable()->unique()->after('terbuka_untuk_umum');
        });
    }

    public function down(): void
    {
        Schema::table('job_fairs', function (Blueprint $table) {
            $table->dropUnique(['gate_token']);
            $table->dropColumn('gate_token');
        });
    }
};
