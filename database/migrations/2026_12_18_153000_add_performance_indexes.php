<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lowongans', function (Blueprint $table) {
            $table->index(['status', 'batas_lamaran'], 'idx_lowongans_status_batas');
            $table->index('jurusan_id', 'idx_lowongans_jurusan');
        });

        Schema::table('pkls', function (Blueprint $table) {
            $table->index('nis', 'idx_pkls_nis');
            $table->index('status', 'idx_pkls_status');
        });

        Schema::table('lamarans', function (Blueprint $table) {
            $table->index('status', 'idx_lamarans_status');
        });

        Schema::table('perusahaans', function (Blueprint $table) {
            $table->index('status_verifikasi', 'idx_perusahaans_status');
        });

        Schema::table('alumni_referrals', function (Blueprint $table) {
            $table->index(['status', 'jurusan_id'], 'idx_referrals_status_jurusan');
        });

        Schema::table('alumnis', function (Blueprint $table) {
            $table->index('is_siswa_kelas_12', 'idx_alumnis_kelas12');
            $table->index('perlu_verifikasi_bkk', 'idx_alumnis_perlu_verif');
        });
    }

    public function down(): void
    {
        Schema::table('lowongans', function (Blueprint $table) {
            $table->dropIndex('idx_lowongans_status_batas');
            $table->dropIndex('idx_lowongans_jurusan');
        });

        Schema::table('pkls', function (Blueprint $table) {
            $table->dropIndex('idx_pkls_nis');
            $table->dropIndex('idx_pkls_status');
        });

        Schema::table('lamarans', function (Blueprint $table) {
            $table->dropIndex('idx_lamarans_status');
        });

        Schema::table('perusahaans', function (Blueprint $table) {
            $table->dropIndex('idx_perusahaans_status');
        });

        Schema::table('alumni_referrals', function (Blueprint $table) {
            $table->dropIndex('idx_referrals_status_jurusan');
        });

        Schema::table('alumnis', function (Blueprint $table) {
            $table->dropIndex('idx_alumnis_kelas12');
            $table->dropIndex('idx_alumnis_perlu_verif');
        });
    }
};
