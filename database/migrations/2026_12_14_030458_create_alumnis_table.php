<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('alumnis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('jurusan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('alamat')->nullable();
            $table->string('provinsi')->nullable();
            $table->string('kabupaten_kota')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('kelurahan')->nullable();
            $table->string('kode_pos')->nullable();
            
            // Pendidikan
            $table->integer('tahun_lulus');
            $table->string('nis')->unique();
            $table->string('nisn')->unique();
            
            // Status saat ini
            $table->enum('status', ['bekerja', 'kuliah', 'wirausaha', 'belum_bekerja', 'lainnya'])->default('belum_bekerja');
            $table->string('pekerjaan')->nullable();
            $table->string('nama_perusahaan')->nullable();
            $table->string('posisi')->nullable();
            $table->decimal('penghasilan', 10, 0)->nullable();
            $table->date('tanggal_mulai_kerja')->nullable();
            
            // Pendidikan lanjut
            $table->string('nama_pt')->nullable();
            $table->string('jurusan_pt')->nullable();
            $table->integer('tahun_mulai_kuliah')->nullable();
            
            // Keahlian
            $table->json('keahlian')->nullable(); // JSON array of skills
            
            // Kontak darurat
            $table->string('kontak_darurat_nama')->nullable();
            $table->string('kontak_darurat_hubungan')->nullable();
            $table->string('kontak_darurat_telepon')->nullable();
            
            // Pengaturan privasi
            $table->boolean('izin_tampil_perusahaan')->default(false);
            $table->boolean('izin_penghasilan')->default(false);
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index(['tahun_lulus', 'jurusan_id']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alumnis');
    }
};
