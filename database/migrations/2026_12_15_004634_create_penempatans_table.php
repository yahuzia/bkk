<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penempatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumni_id')->constrained('alumnis')->cascadeOnDelete();
            $table->foreignId('perusahaan_id')->nullable()->constrained('perusahaans')->nullOnDelete();
            $table->foreignId('lowongan_id')->nullable()->constrained('lowongans')->nullOnDelete();
            $table->string('nama_perusahaan')->nullable();
            $table->string('posisi');
            $table->date('tanggal_mulai')->nullable();
            $table->string('sumber')->nullable(); // bkk, mandiri, jobfair
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('penempatans'); }
};
