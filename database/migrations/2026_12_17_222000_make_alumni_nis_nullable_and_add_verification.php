<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumnis', function (Blueprint $table) {
            $table->string('nis')->nullable()->change();
            $table->string('nisn')->nullable()->change();
            $table->boolean('perlu_verifikasi_bkk')->default(false)->after('is_siswa_kelas_12');
            $table->timestamp('verified_at')->nullable()->after('perlu_verifikasi_bkk');
        });
    }

    public function down(): void
    {
        Schema::table('alumnis', function (Blueprint $table) {
            $table->dropColumn(['perlu_verifikasi_bkk', 'verified_at']);
        });
    }
};
