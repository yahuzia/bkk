<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tracer_questions', function (Blueprint $table) {
            if (! Schema::hasColumn('tracer_questions', 'is_status_question')) {
                $table->boolean('is_status_question')->default(false)->after('untuk_status');
            }
        });

        if (! Schema::hasTable('site_settings')) {
            Schema::create('site_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('posts')) {
            Schema::create('posts', function (Blueprint $table) {
                $table->id();
                $table->string('judul');
                $table->string('slug')->unique();
                $table->enum('kategori', ['berita', 'pengumuman', 'agenda'])->default('berita');
                $table->text('ringkasan')->nullable();
                $table->longText('konten');
                $table->string('gambar_path')->nullable();
                $table->date('tanggal_acara')->nullable();
                $table->boolean('is_published')->default(true);
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('galleries')) {
            Schema::create('galleries', function (Blueprint $table) {
                $table->id();
                $table->string('judul');
                $table->string('kegiatan')->nullable();
                $table->text('deskripsi')->nullable();
                $table->string('gambar_path');
                $table->date('tanggal')->nullable();
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lowongan_reports')) {
            Schema::create('lowongan_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lowongan_id')->constrained('lowongans')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('pelapor_nama')->nullable();
                $table->string('pelapor_kontak')->nullable();
                $table->text('alasan');
                $table->enum('status', ['baru', 'ditinjau', 'selesai'])->default('baru');
                $table->text('catatan_admin')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lowongan_reports');
        Schema::dropIfExists('galleries');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('site_settings');
        Schema::table('tracer_questions', function (Blueprint $table) {
            if (Schema::hasColumn('tracer_questions', 'is_status_question')) {
                $table->dropColumn('is_status_question');
            }
        });
    }
};
