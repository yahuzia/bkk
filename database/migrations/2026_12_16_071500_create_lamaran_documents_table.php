<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lamaran_documents')) {
            Schema::create('lamaran_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lamaran_id')->constrained('lamarans')->cascadeOnDelete();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('nama_berkas');
                $table->text('instruksi')->nullable();
                $table->date('batas_waktu')->nullable();
                $table->enum('status', ['diminta', 'diunggah', 'revisi', 'disetujui'])->default('diminta');
                $table->string('file_path')->nullable();
                $table->string('file_asli')->nullable();
                $table->text('catatan_perekrut')->nullable();
                $table->timestamp('uploaded_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lamaran_documents');
    }
};
