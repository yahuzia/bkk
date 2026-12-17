<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_fairs', function (Blueprint $table) {
            $table->boolean('terbuka_untuk_umum')->default(false)->after('status');
        });

        Schema::table('job_fair_participants', function (Blueprint $table) {
            $table->unsignedBigInteger('alumni_id')->nullable()->change();
            $table->enum('tipe_peserta', ['alumni', 'umum'])->default('alumni')->after('alumni_id');
            $table->string('umum_nama', 150)->nullable()->after('tipe_peserta');
            $table->string('umum_nik', 30)->nullable()->after('umum_nama');
            $table->string('umum_email', 150)->nullable()->after('umum_nik');
            $table->string('umum_phone', 30)->nullable()->after('umum_email');
            $table->string('umum_pendidikan', 100)->nullable()->after('umum_phone');
            $table->string('umum_asal_sekolah', 150)->nullable()->after('umum_pendidikan');
            $table->string('umum_keahlian', 255)->nullable()->after('umum_asal_sekolah');
            $table->string('umum_cv_path', 255)->nullable()->after('umum_keahlian');
        });

        Schema::table('job_fair_applications', function (Blueprint $table) {
            $table->unsignedBigInteger('alumni_id')->nullable()->change();
            $table->foreignId('job_fair_participant_id')->nullable()->after('alumni_id')->constrained('job_fair_participants')->cascadeOnDelete();
            $table->unique(['job_fair_company_id', 'job_fair_participant_id'], 'jf_app_company_participant_unique');
        });
    }

    public function down(): void
    {
        Schema::table('job_fair_applications', function (Blueprint $table) {
            $table->dropUnique('jf_app_company_participant_unique');
            $table->dropConstrainedForeignId('job_fair_participant_id');
        });

        Schema::table('job_fair_participants', function (Blueprint $table) {
            $table->dropColumn([
                'tipe_peserta',
                'umum_nama',
                'umum_nik',
                'umum_email',
                'umum_phone',
                'umum_pendidikan',
                'umum_asal_sekolah',
                'umum_keahlian',
                'umum_cv_path',
            ]);
        });

        Schema::table('job_fairs', function (Blueprint $table) {
            $table->dropColumn('terbuka_untuk_umum');
        });
    }
};
