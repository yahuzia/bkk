<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumni;
use App\Models\Jurusan;
use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    private function authorizeRootAdmin(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasRole('admin'), 403, 'Hanya Admin Utama yang dapat mengakses.');
    }

    private function authorizeManage(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin', 'staff_bkk']), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeRootAdmin();
        $q = User::with(['roles', 'jurusan'])->latest();
        if ($request->filled('role')) {
            $q->whereHas('roles', fn ($r) => $r->where('name', $request->role));
        }
        if ($request->filled('q')) {
            $term = $request->q;
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }
        $users = $q->paginate(20)->withQueryString();
        $roles = Role::orderBy('id')->get();
        $jurusans = Jurusan::orderBy('nama')->get();

        return view('admin.users.index', compact('users', 'roles', 'jurusans'));
    }

    public function store(Request $request)
    {
        $this->authorizeRootAdmin();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
        ]);

        $role = Role::find($data['role_id']);
        if ($role?->name === 'guru_kaprog' && empty($data['jurusan_id'])) {
            return back()->withInput()->with('error', 'Akun Guru / Kaprog wajib memilih jurusan binaannya.');
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'jurusan_id' => $data['jurusan_id'] ?? null,
            'is_active' => true,
            'data_consent' => true,
            'data_consent_at' => now(),
            'email_verified_at' => now(),
        ]);
        $user->roles()->sync([$data['role_id']]);
        if ($role = Role::find($data['role_id'])) {
            $this->ensureRoleProfile($user, $role, $data['jurusan_id'] ?? null);
        }
        ActivityLog::record('user_create', "Admin membuat akun: {$user->name} ({$user->email})", $user);

        return back()->with('success', "Akun {$user->name} berhasil dibuat.");
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeRootAdmin();
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'role_id' => ['required', 'exists:roles,id'],
            'jurusan_id' => ['nullable', 'exists:jurusans,id'],
            'is_active' => ['nullable', 'boolean'],
            'new_password' => ['nullable', 'string', 'min:8'],
        ]);

        if (! empty($data['email']) && User::where('email', $data['email'])->where('id', '!=', $user->id)->exists()) {
            return back()->with('error', 'Email tersebut sudah digunakan oleh akun lain.');
        }

        $role = Role::find($data['role_id']);
        if ($role?->name === 'guru_kaprog' && empty($data['jurusan_id'])) {
            return back()->withInput()->with('error', 'Akun Guru / Kaprog wajib memilih jurusan binaannya.');
        }

        $isActive = $user->id === Auth::id() ? true : $request->boolean('is_active');
        $update = [
            'jurusan_id' => $data['jurusan_id'] ?? null,
            'is_active' => $isActive,
        ];
        if (! empty($data['name'])) {
            $update['name'] = $data['name'];
        }
        if (! empty($data['email'])) {
            $update['email'] = $data['email'];
        }
        if (! empty($data['new_password'])) {
            $update['password'] = Hash::make($data['new_password']);
        }
        $user->update($update);
        $user->roles()->sync([$data['role_id']]);
        if ($role = Role::find($data['role_id'])) {
            $this->ensureRoleProfile($user->fresh(), $role, $data['jurusan_id'] ?? null);
        }
        ActivityLog::record('user_update', "Admin memperbarui akun: {$user->name}", $user);

        return back()->with('success', "Pengaturan akun {$user->name} diperbarui.");
    }

    private function ensureRoleProfile(User $user, Role $role, ?int $jurusanId): void
    {
        if ($role->name === 'perusahaan'
            && ! $user->perusahaanMember()->exists()
            && ! Perusahaan::withTrashed()->where('user_id', $user->id)->exists()) {
            Perusahaan::create([
                'user_id' => $user->id,
                'nama_perusahaan' => $user->name,
                'nama_pic' => $user->name,
                'email_pic' => $user->email,
                'no_pic' => $user->phone,
                'status_verifikasi' => 'disetujui',
                'diverifikasi_pada' => now(),
            ]);
        }

        if ($role->name === 'alumni' && ! Alumni::withTrashed()->where('user_id', $user->id)->exists()) {
            $resolvedJurusanId = $jurusanId ?: Jurusan::where('is_active', true)->value('id') ?: Jurusan::value('id');
            if ($resolvedJurusanId) {
                Alumni::create([
                    'user_id' => $user->id,
                    'jurusan_id' => $resolvedJurusanId,
                    'tahun_lulus' => (int) date('Y'),
                    'perlu_verifikasi_bkk' => true,
                    'status' => 'belum_bekerja',
                ]);
            }
        }
    }

    public function destroy(User $user)
    {
        $this->authorizeRootAdmin();
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Tidak dapat menghapus akun Anda sendiri.');
        }
        $name = $user->name;
        $user->delete();
        ActivityLog::record('user_delete', "Admin menghapus akun: {$name}");

        return back()->with('success', "Akun {$name} telah dihapus.");
    }

    public function jurusansIndex()
    {
        $this->authorizeRootAdmin();
        $jurusans = Jurusan::withCount(['alumni', 'lowongans', 'pkls'])->orderBy('nama')->get();

        return view('admin.jurusans.index', compact('jurusans'));
    }

    public function jurusansStore(Request $request)
    {
        $this->authorizeRootAdmin();
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode'))),
        ]);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:jurusans,kode'],
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
        ]);
        $data['is_active'] = true;
        $j = Jurusan::create($data);
        ActivityLog::record('jurusan_create', "Jurusan ditambahkan: {$j->kode} - {$j->nama}", $j);

        return back()->with('success', 'Jurusan berhasil ditambahkan.');
    }

    public function jurusansUpdate(Request $request, Jurusan $jurusan)
    {
        $this->authorizeRootAdmin();
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode'))),
        ]);
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('jurusans', 'kode')->ignore($jurusan->id)],
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $jurusan->update([
            'kode' => $data['kode'],
            'nama' => trim($data['nama']),
            'deskripsi' => $data['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);
        ActivityLog::record('jurusan_update', "Jurusan diperbarui: {$jurusan->kode} - {$jurusan->nama}", $jurusan);

        return back()->with('success', "Jurusan {$jurusan->kode} berhasil diperbarui.");
    }

    public function jurusansToggle(Jurusan $jurusan)
    {
        $this->authorizeRootAdmin();
        $jurusan->update(['is_active' => ! $jurusan->is_active]);

        return back()->with('success', 'Status jurusan diperbarui.');
    }

    public function jurusansDestroy(Jurusan $jurusan)
    {
        $this->authorizeRootAdmin();
        $label = "{$jurusan->kode} - {$jurusan->nama}";

        DB::transaction(function () use ($jurusan) {
            Alumni::where('jurusan_id', $jurusan->id)->update(['jurusan_id' => null]);
            Lowongan::where('jurusan_id', $jurusan->id)->update(['jurusan_id' => null]);
            Pkl::where('jurusan_id', $jurusan->id)->update(['jurusan_id' => null]);
            User::where('jurusan_id', $jurusan->id)->update(['jurusan_id' => null]);
            $jurusan->delete();
        });

        ActivityLog::record('jurusan_delete', "Jurusan dihapus: {$label}");

        return back()->with('success', "Jurusan {$label} berhasil dihapus.");
    }
}
