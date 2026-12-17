<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_periods', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->year('tahun_lulus_target')->nullable();
            $table->date('mulai')->nullable();
            $table->date('selesai')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('tracer_periods'); }
};
