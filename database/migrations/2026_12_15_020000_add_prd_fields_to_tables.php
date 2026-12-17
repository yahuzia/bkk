<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'data_consent_at')) {
                $table->timestamp('data_consent_at')->nullable()->after('data_consent');
            }
            if (! Schema::hasColumn('users', 'jurusan_id')) {
                $table->foreignId('jurusan_id')->nullable()->after('is_active')->constrained('jurusans')->nullOnDelete();
            }
        });

        Schema::table('perusahaans', function (Blueprint $table) {
            if (! Schema::hasColumn('perusahaans', 'nib')) {
                $table->string('nib', 100)->nullable()->after('nama_perusahaan');
            }
            if (! Schema::hasColumn('perusahaans', 'mou_nomor')) {
                $table->string('mou_nomor', 120)->nullable()->after('catatan_verifikasi');
            }
            if (! Schema::hasColumn('perusahaans', 'mou_berakhir')) {
                $table->date('mou_berakhir')->nullable()->after('mou_nomor');
            }
        });

        Schema::table('lamarans', function (Blueprint $table) {
            if (! Schema::hasColumn('lamarans', 'cv_snapshot')) {
                $table->json('cv_snapshot')->nullable()->after('dijadwalkan_wawancara');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lamarans', function (Blueprint $table) {
            if (Schema::hasColumn('lamarans', 'cv_snapshot')) {
                $table->dropColumn('cv_snapshot');
            }
        });
        Schema::table('perusahaans', function (Blueprint $table) {
            foreach (['mou_berakhir', 'mou_nomor', 'nib'] as $col) {
                if (Schema::hasColumn('perusahaans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'jurusan_id')) {
                $table->dropConstrainedForeignId('jurusan_id');
            }
            if (Schema::hasColumn('users', 'data_consent_at')) {
                $table->dropColumn('data_consent_at');
            }
        });
    }
};
