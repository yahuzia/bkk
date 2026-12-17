<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sertifikats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumni_id')->constrained('alumnis')->cascadeOnDelete();
            $table->string('nama');
            $table->string('penerbit')->nullable();
            $table->string('jenis')->nullable();
            $table->string('nomor')->nullable();
            $table->year('tahun')->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->string('file_path');
            $table->string('file_asli')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikats');
    }
};
