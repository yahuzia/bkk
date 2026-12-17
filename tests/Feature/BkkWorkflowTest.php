<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Jurusan;
use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Models\Role;
use App\Models\TracerPeriod;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BkkWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_successfully(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertStatus(200);
        $this->get('/tentang')->assertStatus(200);
        $this->get('/lowongan')->assertStatus(200);
        $this->get('/job-fair')->assertStatus(200);
        $this->get('/kontak')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
    }

    public function test_admin_can_access_dashboard_pkl_laporan_and_tracer(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@bkk.example')->firstOrFail();

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/pkl')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/laporan')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/perusahaan')->assertStatus(200);

        $period = TracerPeriod::create(['nama' => 'Tracer 2026', 'is_active' => true]);
        $this->actingAs($admin)->get("/admin/tracer/{$period->id}")->assertStatus(200);
    }

    public function test_unverified_company_job_is_forced_to_draft_and_alumni_can_apply_after_approval(): void
    {
        $this->seed(DatabaseSeeder::class);
        $jurusan = Jurusan::firstOrFail();

        $companyUser = User::create([
            'name' => 'HR Mitra',
            'email' => 'hr@mitra.test',
            'password' => 'password123',
            'is_active' => true,
            'data_consent' => true,
        ]);
        $companyUser->roles()->attach(Role::where('name', 'perusahaan')->firstOrFail()->id);
        $perusahaan = Perusahaan::create([
            'user_id' => $companyUser->id,
            'nama_perusahaan' => 'PT Mitra Test',
            'nama_pic' => 'HR',
            'status_verifikasi' => 'pending',
        ]);

        $this->actingAs($companyUser)->post('/perusahaan/lowongan', [
            'judul' => 'Teknisi Jaringan',
            'tipe' => 'fulltime',
            'jurusan_id' => $jurusan->id,
            'status' => 'aktif',
        ])->assertRedirect('/perusahaan/lowongan');

        $lowongan = Lowongan::firstOrFail();
        $this->assertSame('draft', $lowongan->status);

        $perusahaan->update(['status_verifikasi' => 'disetujui']);
        $lowongan->update(['status' => 'aktif']);

        $alumniUser = User::create([
            'name' => 'Budi Alumni',
            'email' => 'budi@alumni.test',
            'password' => 'password123',
            'nis' => '10001',
            'nisn' => '0010001',
            'is_active' => true,
            'data_consent' => true,
        ]);
        $alumniUser->roles()->attach(Role::where('name', 'alumni')->firstOrFail()->id);
        Alumni::create([
            'user_id' => $alumniUser->id,
            'jurusan_id' => $jurusan->id,
            'tahun_lulus' => 2025,
            'nis' => '10001',
            'nisn' => '0010001',
            'keahlian' => ['Mikrotik', 'Fiber Optic'],
        ]);

        $this->actingAs($alumniUser)->get('/alumni/cv')->assertStatus(200)->assertSee('Mikrotik');
        $this->actingAs($alumniUser)->post("/alumni/lamar/{$lowongan->id}")->assertSessionHas('success');
    }
}
