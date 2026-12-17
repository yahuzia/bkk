<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracer_period_id')->constrained()->cascadeOnDelete();
            $table->string('bagian')->nullable(); // section
            $table->text('pertanyaan');
            $table->string('tipe')->default('text'); // text, textarea, select, radio, number
            $table->json('opsi')->nullable();
            $table->string('untuk_status')->nullable(); // bekerja/kuliah/wirausaha/belum_bekerja/lainnya/null=all
            $table->boolean('wajib')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('tracer_questions'); }
};
