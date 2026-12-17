<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumnis', function (Blueprint $table) {
            if (! Schema::hasColumn('alumnis', 'is_siswa_kelas_12')) {
                $table->boolean('is_siswa_kelas_12')->default(false)->after('tahun_lulus');
            }
            if (! Schema::hasColumn('alumnis', 'wali_kelas')) {
                $table->string('wali_kelas', 100)->nullable()->after('is_siswa_kelas_12');
            }
            if (! Schema::hasColumn('alumnis', 'pengalaman')) {
                $table->json('pengalaman')->nullable()->after('keahlian');
            }
            if (! Schema::hasColumn('alumnis', 'contact_update_token')) {
                $table->string('contact_update_token', 64)->nullable()->unique()->after('izin_penghasilan');
            }
            if (! Schema::hasColumn('alumnis', 'deletion_requested_at')) {
                $table->timestamp('deletion_requested_at')->nullable()->after('contact_update_token');
            }
        });

        Schema::table('job_fairs', function (Blueprint $table) {
            if (! Schema::hasColumn('job_fairs', 'panitia')) {
                $table->text('panitia')->nullable()->after('deskripsi');
            }
        });

        if (! Schema::hasTable('alumni_contact_logs')) {
            Schema::create('alumni_contact_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('alumni_id')->constrained('alumnis')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('metode', 50)->default('WhatsApp');
                $table->string('hasil', 100)->nullable();
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->id();
                $table->string('nama');
                $table->string('email');
                $table->string('telepon', 30)->nullable();
                $table->string('subjek');
                $table->text('pesan');
                $table->enum('status', ['baru', 'dibaca', 'selesai'])->default('baru');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('job_fair_companies')) {
            Schema::create('job_fair_companies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_fair_id')->constrained('job_fairs')->cascadeOnDelete();
                $table->foreignId('perusahaan_id')->constrained('perusahaans')->cascadeOnDelete();
                $table->string('posisi_dibuka')->nullable();
                $table->string('kebutuhan_stan')->nullable();
                $table->string('booth_kode', 30)->nullable();
                $table->enum('status', ['terdaftar', 'disetujui', 'batal'])->default('terdaftar');
                $table->timestamps();
                $table->unique(['job_fair_id', 'perusahaan_id']);
            });
        }

        if (! Schema::hasTable('lowongan_recommendations')) {
            Schema::create('lowongan_recommendations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lowongan_id')->constrained('lowongans')->cascadeOnDelete();
                $table->foreignId('alumni_id')->constrained('alumnis')->cascadeOnDelete();
                $table->foreignId('rekomendasi_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->text('catatan')->nullable();
                $table->timestamps();
                $table->unique(['lowongan_id', 'alumni_id']);
            });
        }

        if (! Schema::hasTable('perusahaan_members')) {
            Schema::create('perusahaan_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('perusahaan_id')->constrained('perusahaans')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->enum('peran', ['admin_perusahaan', 'perekrut'])->default('perekrut');
                $table->timestamps();
                $table->unique(['perusahaan_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('perusahaan_members');
        Schema::dropIfExists('lowongan_recommendations');
        Schema::dropIfExists('job_fair_companies');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('alumni_contact_logs');
        Schema::table('job_fairs', function (Blueprint $table) {
            if (Schema::hasColumn('job_fairs', 'panitia')) {
                $table->dropColumn('panitia');
            }
        });
        Schema::table('alumnis', function (Blueprint $table) {
            foreach (['deletion_requested_at', 'contact_update_token', 'pengalaman', 'wali_kelas', 'is_siswa_kelas_12'] as $col) {
                if (Schema::hasColumn('alumnis', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
