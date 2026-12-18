<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_fair_applications', function (Blueprint $table) {
            $table->unsignedTinyInteger('skor_komunikasi')->nullable()->after('catatan');
            $table->unsignedTinyInteger('skor_teknis')->nullable()->after('skor_komunikasi');
            $table->unsignedTinyInteger('skor_sikap')->nullable()->after('skor_teknis');
            $table->decimal('skor_rata_rata', 4, 2)->nullable()->after('skor_sikap');
            $table->string('rekomendasi_hasil', 30)->nullable()->after('skor_rata_rata'); // direkomendasikan, cadangan, tidak_cocok
            $table->foreignId('dinilai_oleh')->nullable()->after('rekomendasi_hasil')->constrained('users')->nullOnDelete();
            $table->timestamp('dinilai_pada')->nullable()->after('dinilai_oleh');
        });

        Schema::table('lamarans', function (Blueprint $table) {
            $table->foreignId('diproses_oleh')->nullable()->after('catatan')->constrained('users')->nullOnDelete();
            $table->decimal('skor_wawancara', 4, 2)->nullable()->after('diproses_oleh');
            $table->string('rekomendasi_hasil', 30)->nullable()->after('skor_wawancara');
        });
    }

    public function down(): void
    {
        Schema::table('job_fair_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dinilai_oleh');
            $table->dropColumn([
                'skor_komunikasi',
                'skor_teknis',
                'skor_sikap',
                'skor_rata_rata',
                'rekomendasi_hasil',
                'dinilai_pada',
            ]);
        });

        Schema::table('lamarans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diproses_oleh');
            $table->dropColumn(['skor_wawancara', 'rekomendasi_hasil']);
        });
    }
};
