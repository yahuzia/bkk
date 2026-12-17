# Database Schema - Aplikasi Web BKK Sekolah

Skema aktual aplikasi menggunakan migrasi Laravel pada `database/migrations/` (SQLite di pengembangan, MySQL di produksi).

## Ringkasan Tabel

### 1. Inti Pengguna, Peran, & Pengaturan
- `users`: akun pengguna (`id`, `nis`, `nisn`, `name`, `email`, `phone`, `password`, `avatar`, `is_active`, `jurusan_id`, `data_consent`, `data_consent_at`, `remember_token`, `timestamps`, `deleted_at`)
- `roles`: peran sistem (`admin`, `staff_bkk`, `kepala_sekolah`, `guru_kaprog`, `alumni`, `perusahaan`)
- `user_roles`: pivot `user_id` & `role_id`
- `password_reset_tokens`, `sessions`, `cache`, `jobs`, `notifications` (notifikasi dalam aplikasi), `activity_logs` (log aktivitas)
- `site_settings`: pengaturan dinamis identitas sekolah & tahun ajaran (`key`, `value`)

### 2. Master Akademik, Alumni, Sertifikat, & PKL
- `jurusans`: program keahlian (`kode`, `nama`, `deskripsi`, `tahun_berdiri`, `is_active`)
- `alumnis`: profil alumni (`user_id`, `jurusan_id`, `tahun_lulus`, `nis`, `nisn`, `status`, `pekerjaan`, `nama_perusahaan`, `posisi`, `penghasilan`, `tanggal_mulai_kerja`, `nama_pt`, `jurusan_pt`, `keahlian` JSON, `izin_tampil_perusahaan`, `izin_penghasilan`, `deleted_at`)
- `sertifikats`: berkas sertifikat privat pada disk `local` (`alumni_id`, `nama`, `penerbit`, `jenis`, `nomor`, `tahun`, `berlaku_sampai`, `file_path`, `file_asli`)
- `pkls`: riwayat PKL hasil input/impor kaprog (`nama_siswa`, `nis`, `kelas`, `jurusan_id`, `perusahaan_id`, `nama_perusahaan`, `pembimbing_sekolah`, `pembimbing_industri`, `tanggal_mulai`, `tanggal_selesai`, `status`)

### 3. Perusahaan, Lowongan, Lamaran, & Penempatan
- `perusahaans`: mitra industri (`user_id`, `nama_perusahaan`, `nib`, `bidang_usaha`, `alamat`, `kota`, `provinsi`, `website`, `nama_pic`, `jabatan_pic`, `no_pic`, `email_pic`, `deskripsi`, `status_verifikasi` [`pending|disetujui|ditolak`], `diverifikasi_pada`, `catatan_verifikasi`, `mou_nomor`, `mou_berakhir`, `deleted_at`)
- `lowongans`: lowongan kerja (`perusahaan_id`, `dibuat_oleh`, `judul`, `deskripsi`, `kualifikasi`, `jurusan_id`, `tipe`, `lokasi`, `gaji_min`, `gaji_max`, `batas_lamaran`, `status` [`draft|aktif|ditutup`], `sumber` [`perusahaan|admin`], `brosur_path`, `deleted_at`)
- `lamarans`: lamaran alumni (`lowongan_id`, `alumni_id`, `status` [`dikirim|seleksi_berkas|tes|wawancara|diterima|ditolak`], `catatan`, `dijadwalkan_wawancara`, `cv_snapshot` JSON)
- `penempatans`: catatan penempatan kerja (`alumni_id`, `perusahaan_id`, `lowongan_id`, `nama_perusahaan`, `posisi`, `tanggal_mulai`, `sumber`, `catatan`)
- `lowongan_reports`: laporan lowongan mencurigakan (`lowongan_id`, `user_id`, `pelapor_nama`, `pelapor_kontak`, `alasan`, `status` [`baru|ditinjau|selesai`], `catatan_admin`)

### 4. Tracer Study
- `tracer_periods`: periode survei (`nama`, `tahun_lulus_target`, `mulai`, `selesai`, `is_active`, `deskripsi`)
- `tracer_questions`: pertanyaan kuesioner (`tracer_period_id`, `bagian`, `pertanyaan`, `tipe`, `opsi` JSON, `untuk_status`, `is_status_question`, `wajib`, `urutan`)
- `tracer_invitations`: undangan tautan unik tanpa login (`tracer_period_id`, `alumni_id`, `token`, `filled_at`)
- `tracer_responses`: jawaban responden (`tracer_invitation_id`, `tracer_question_id`, `jawaban`)

### 5. Job Fair & Konten Publik
- `job_fairs`: event bursa kerja (`nama`, `deskripsi`, `lokasi`, `tanggal_mulai`, `tanggal_selesai`, `status`, `dibuat_oleh`)
- `job_fair_participants`: peserta & tiket QR (`job_fair_id`, `alumni_id`, `token`, `status`, `registered_at`, `checked_in_at`, `checked_in_by`)
- `posts`: berita, pengumuman, dan agenda publik (`judul`, `slug`, `kategori`, `ringkasan`, `konten`, `gambar_path`, `tanggal_acara`, `is_published`, `dibuat_oleh`)
- `galleries`: galeri album foto kegiatan (`judul`, `kegiatan`, `deskripsi`, `gambar_path`, `tanggal`, `dibuat_oleh`)
