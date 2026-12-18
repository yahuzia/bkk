<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumni_id')->constrained('alumnis')->cascadeOnDelete();
            $table->foreignId('jurusan_id')->nullable()->constrained('jurusans')->nullOnDelete();
            $table->string('jenis', 30)->default('kerja'); // kerja, pkl, kerja_dan_pkl
            $table->string('nama_instansi', 180);
            $table->string('bidang_usaha', 150)->nullable();
            $table->string('kota', 100)->nullable();
            $table->string('alamat_instansi', 500)->nullable();
            $table->string('posisi', 180);
            $table->unsignedInteger('kuota')->nullable();
            $table->string('jabatan_alumni', 150)->nullable();
            $table->string('kontak_hrd_nama', 120)->nullable();
            $table->string('kontak_hrd_jabatan', 100)->nullable();
            $table->string('kontak_hrd_telepon', 50)->nullable();
            $table->string('kontak_hrd_email', 150)->nullable();
            $table->text('deskripsi');
            $table->date('batas_tanggal')->nullable();
            $table->boolean('bersedia_penghubung')->default(true);
            $table->string('lampiran_path')->nullable();
            $table->string('status', 30)->default('menunggu'); // menunggu, diproses, disetujui_tayang, diteruskan_pkl, ditutup, ditolak
            $table->text('catatan_bkk')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->foreignId('perusahaan_id')->nullable()->constrained('perusahaans')->nullOnDelete();
            $table->foreignId('lowongan_id')->nullable()->constrained('lowongans')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_referrals');
    }
};
