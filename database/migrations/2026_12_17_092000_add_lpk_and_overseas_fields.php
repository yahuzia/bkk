<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perusahaans', function (Blueprint $table) {
            $table->string('jenis_mitra', 20)->default('perusahaan')->after('nama_perusahaan');
            $table->string('nomor_izin_lpk', 120)->nullable()->after('nib');
            $table->string('negara_tujuan', 150)->nullable()->after('bidang_usaha');
            $table->string('mou_lpk_nomor', 120)->nullable()->after('mou_pkl_file_path');
            $table->date('mou_lpk_mulai')->nullable()->after('mou_lpk_nomor');
            $table->date('mou_lpk_berakhir')->nullable()->after('mou_lpk_mulai');
            $table->string('mou_lpk_file_path')->nullable()->after('mou_lpk_berakhir');
        });

        Schema::table('lowongans', function (Blueprint $table) {
            $table->boolean('is_luar_negeri')->default(false)->after('lokasi');
            $table->string('negara_tujuan', 100)->nullable()->after('is_luar_negeri');
            $table->string('program_lpk', 120)->nullable()->after('negara_tujuan');
            $table->string('durasi_pelatihan', 100)->nullable()->after('program_lpk');
            $table->string('skema_biaya', 255)->nullable()->after('durasi_pelatihan');
        });
    }

    public function down(): void
    {
        Schema::table('lowongans', function (Blueprint $table) {
            $table->dropColumn([
                'is_luar_negeri',
                'negara_tujuan',
                'program_lpk',
                'durasi_pelatihan',
                'skema_biaya',
            ]);
        });

        Schema::table('perusahaans', function (Blueprint $table) {
            $table->dropColumn([
                'jenis_mitra',
                'nomor_izin_lpk',
                'negara_tujuan',
                'mou_lpk_nomor',
                'mou_lpk_mulai',
                'mou_lpk_berakhir',
                'mou_lpk_file_path',
            ]);
        });
    }
};
