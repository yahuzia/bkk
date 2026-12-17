<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracer_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('alumni_id')->constrained('alumnis')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('filled_at')->nullable();
            $table->timestamps();
            $table->unique(['tracer_period_id', 'alumni_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('tracer_invitations'); }
};
