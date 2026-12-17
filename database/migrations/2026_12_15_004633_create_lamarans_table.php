<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lamarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lowongan_id')->constrained('lowongans')->cascadeOnDelete();
            $table->foreignId('alumni_id')->constrained('alumnis')->cascadeOnDelete();
            $table->enum('status', ['dikirim','seleksi_berkas','tes','wawancara','diterima','ditolak'])->default('dikirim');
            $table->text('catatan')->nullable();
            $table->timestamp('dijadwalkan_wawancara')->nullable();
            $table->timestamps();
            $table->unique(['lowongan_id','alumni_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('lamarans'); }
};
