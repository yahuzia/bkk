<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_fair_applications', function (Blueprint $table) {
            $table->index(['job_fair_company_id', 'status', 'nomor_antrean'], 'idx_jf_app_company_status_no');
            $table->index(['job_fair_participant_id', 'updated_at'], 'idx_jf_app_participant_upd');
            $table->index(['alumni_id', 'updated_at'], 'idx_jf_app_alumni_upd');
        });

        Schema::table('job_fair_participants', function (Blueprint $table) {
            $table->index(['job_fair_id', 'tipe_peserta', 'umum_phone'], 'idx_jf_part_event_phone');
            $table->index(['job_fair_id', 'tipe_peserta', 'umum_nik'], 'idx_jf_part_event_nik');
        });
    }

    public function down(): void
    {
        Schema::table('job_fair_applications', function (Blueprint $table) {
            $table->dropIndex('idx_jf_app_company_status_no');
            $table->dropIndex('idx_jf_app_participant_upd');
            $table->dropIndex('idx_jf_app_alumni_upd');
        });

        Schema::table('job_fair_participants', function (Blueprint $table) {
            $table->dropIndex('idx_jf_part_event_phone');
            $table->dropIndex('idx_jf_part_event_nik');
        });
    }
};
