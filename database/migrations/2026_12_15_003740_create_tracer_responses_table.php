<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracer_invitation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tracer_question_id')->constrained()->cascadeOnDelete();
            $table->text('jawaban')->nullable();
            $table->timestamps();
            $table->unique(['tracer_invitation_id', 'tracer_question_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('tracer_responses'); }
};
