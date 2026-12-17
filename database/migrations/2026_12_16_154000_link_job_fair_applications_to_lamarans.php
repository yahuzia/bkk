<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_fair_companies', function (Blueprint $table) {
            $table->foreignId('lowongan_id')->nullable()->after('perusahaan_id')->constrained('lowongans')->nullOnDelete();
            $table->string('qr_token', 32)->nullable()->unique()->after('booth_kode');
        });

        Schema::table('job_fair_applications', function (Blueprint $table) {
            $table->foreignId('lamaran_id')->nullable()->after('alumni_id')->constrained('lamarans')->nullOnDelete();
            $table->timestamp('notified_ready_at')->nullable()->after('scanned_at');
        });
    }

    public function down(): void
    {
        Schema::table('job_fair_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lamaran_id');
            $table->dropColumn('notified_ready_at');
        });

        Schema::table('job_fair_companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lowongan_id');
            $table->dropColumn('qr_token');
        });
    }
};
