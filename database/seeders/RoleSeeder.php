<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'admin',
                'display_name' => 'Admin Utama',
                'description' => 'Admin utama yang mengatur semua aspek aplikasi',
                'permissions' => json_encode(['*']),
                'is_system' => true,
            ],
            [
                'name' => 'staff_bkk',
                'display_name' => 'Staf BKK',
                'description' => 'Staf BKK yang mengelola alumni, perusahaan, lowongan, tracer study',
                'permissions' => json_encode([
                    'alumni.*',
                    'perusahaan.*',
                    'lowongan.*',
                    'tracer_study.*',
                    'job_fair.*',
                    'konten.*',
                    'laporan.*',
                ]),
                'is_system' => true,
            ],
            [
                'name' => 'kepala_sekolah',
                'display_name' => 'Kepala Sekolah',
                'description' => 'Kepala sekolah yang dapat melihat dashboard dan laporan',
                'permissions' => json_encode([
                    'dashboard.view',
                    'laporan.view',
                    'alumni.view',
                    'perusahaan.view',
                    'tracer_study.view',
                ]),
                'is_system' => true,
            ],
            [
                'name' => 'guru_kaprog',
                'display_name' => 'Guru/Kaprog',
                'description' => 'Guru jurusan atau kaprog yang melihat data alumni jurusannya',
                'permissions' => json_encode([
                    'alumni.jurusan.view',
                    'tracer_study.jurusan.view',
                    'kontak_alumni.update',
                ]),
                'is_system' => true,
            ],
            [
                'name' => 'alumni',
                'display_name' => 'Alumni',
                'description' => 'Alumni yang dapat mengisi profil, sertifikat, melamar, dan mengisi tracer study',
                'permissions' => json_encode([
                    'profile.*',
                    'sertifikat.*',
                    'cv.*',
                    'lamaran.*',
                    'tracer_study.fill',
                    'job_fair.register',
                ]),
                'is_system' => true,
            ],
            [
                'name' => 'perusahaan',
                'display_name' => 'Perusahaan',
                'description' => 'Perusahaan mitra yang dapat memasang lowongan dan mengelola pelamar',
                'permissions' => json_encode([
                    'profile_perusahaan.*',
                    'lowongan.*',
                    'pelamar.*',
                    'job_fair.register',
                    'jadwal_wawancara.*',
                ]),
                'is_system' => true,
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['name' => $role['name']],
                $role
            );
        }
    }
}