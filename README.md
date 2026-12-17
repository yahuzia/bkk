# Aplikasi Web Bursa Kerja Khusus (BKK) Sekolah

Platform manajemen **Bursa Kerja Khusus (BKK) Sekolah** berbasis **PHP Laravel 13** dengan Tailwind CSS, Chart.js, QRCodeJS/jsQR, DomPDF, dan Intervention Image.

## Modul Utama

1. **Website Publik & Konten BKK**
   - Beranda dengan statistik aktual, daftar lowongan kerja (Dalam Negeri & Luar Negeri / LPK), agenda Job Fair, halaman profil BKK & mitra (`/tentang`), berita (`/berita`), galeri (`/galeri`), kontak, kebijakan privasi, dan syarat & ketentuan.
2. **Autentikasi, Peran & Pengguna**
   - 6 peran RBAC (`admin`, `staff_bkk`, `kepala_sekolah`, `guru_kaprog`, `alumni`, `perusahaan`) serta sub-akun Tim Perekrut perusahaan.
   - Registrasi & klaim akun alumni berbasis NIS/NISN, serta registrasi mitra **Perusahaan Industri** maupun **LPK / SO Luar Negeri**.
3. **Portal Alumni, Sertifikat & CV**
   - Profil karier, unggah sertifikat (gambar otomatis dikompres WebP), CV otomatis PDF dua template (**Profesional 2 Kolom** & **Deskriptif ATS 1 Kolom**) dengan lampiran sertifikat.
   - Lamar lowongan, unggah berkas onboarding, tiket QR Job Fair, dan menu **Walk-In Interview** dengan monitor antrean real-time & notifikasi giliran.
4. **Portal Perusahaan, LPK & Tim Perekrut**
   - Manajemen lowongan (termasuk program penyaluran luar negeri LPK), seleksi pelamar, permintaan & review berkas onboarding, manajemen stan & antrean Walk-In Interview Job Fair, serta pemantauan MoU (BKK, PKL, LPK).
5. **Admin, Staf BKK, Tracer Study, PKL & Job Fair**
   - Verifikasi mitra, generator & unduhan PDF template MoU (BKK, PKL, LPK), pengingat MoU berakhir <= 60 hari, Tracer Study dinamis standar dinas, PKL, Job Fair dengan cetak penanda ruangan A4, check-in QR, serta opsi **Job Fair Terbuka untuk Umum** (terpisah dari data Tracer Study alumni).

## Menjalankan di Server Produksi

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
npm install && npm run build
php artisan optimize
```

Pastikan **Document Root** web server diarahkan ke folder **`public/`** dan gunakan **HTTPS** agar fitur kamera pemindai QR berjalan di perangkat mobile.

### Akun Default Seeder
- **Admin Utama**: `admin@bkk.example` / `password123` (segera ubah setelah login pertama kali)
