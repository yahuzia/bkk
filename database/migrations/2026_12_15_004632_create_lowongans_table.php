<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lowongans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perusahaan_id')->nullable()->constrained('perusahaans')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->text('kualifikasi')->nullable();
            $table->foreignId('jurusan_id')->nullable()->constrained('jurusans')->nullOnDelete();
            $table->string('tipe')->default('fulltime'); // fulltime, parttime, magang, kontrak
            $table->string('lokasi')->nullable();
            $table->decimal('gaji_min', 12, 0)->nullable();
            $table->decimal('gaji_max', 12, 0)->nullable();
            $table->date('batas_lamaran')->nullable();
            $table->enum('status', ['draft','aktif','ditutup'])->default('aktif');
            $table->enum('sumber', ['perusahaan','admin'])->default('perusahaan');
            $table->string('brosur_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down(): void { Schema::dropIfExists('lowongans'); }
};
