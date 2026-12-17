<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employer_evaluations')) {
            Schema::create('employer_evaluations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('perusahaan_id')->constrained('perusahaans')->cascadeOnDelete();
                $table->foreignId('alumni_id')->nullable()->constrained('alumnis')->nullOnDelete();
                $table->foreignId('jurusan_id')->nullable()->constrained('jurusans')->nullOnDelete();
                $table->string('nama_lulusan');
                $table->unsignedSmallInteger('tahun_lulus')->nullable();
                $table->unsignedTinyInteger('sikap_kerja')->default(4);
                $table->unsignedTinyInteger('kompetensi_teknis')->default(4);
                $table->unsignedTinyInteger('komunikasi')->default(4);
                $table->unsignedTinyInteger('disiplin')->default(4);
                $table->unsignedTinyInteger('kepuasan_umum')->default(4);
                $table->enum('kesesuaian_kurikulum', ['sangat_sesuai', 'sesuai', 'cukup', 'kurang'])->default('sesuai');
                $table->boolean('rekrut_lagi')->default(true);
                $table->text('saran_kurikulum')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employer_evaluations');
    }
};
