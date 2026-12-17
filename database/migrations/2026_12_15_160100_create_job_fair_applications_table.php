<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_fair_applications')) {
            Schema::create('job_fair_applications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_fair_id')->constrained('job_fairs')->cascadeOnDelete();
                $table->foreignId('job_fair_company_id')->constrained('job_fair_companies')->cascadeOnDelete();
                $table->foreignId('alumni_id')->constrained('alumnis')->cascadeOnDelete();
                $table->string('posisi_dilamar')->nullable();
                $table->text('catatan')->nullable();
                $table->enum('status', ['menunggu', 'antre_interview', 'sedang_interview', 'selesai', 'ditolak'])->default('menunggu');
                $table->unsignedInteger('nomor_antrean')->nullable();
                $table->timestamp('scanned_at')->nullable();
                $table->timestamps();
                $table->unique(['job_fair_company_id', 'alumni_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('job_fair_applications');
    }
};
