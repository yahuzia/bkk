<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Gallery;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KontenController extends Controller
{
    public function __construct(private ImageService $images) {}

    private function authorizeManage(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin', 'staff_bkk']), 403);
    }

    private function authorizeRootAdmin(): void
    {
        abort_unless(Auth::user() && Auth::user()->hasRole('admin'), 403, 'Hanya Admin Utama yang dapat mengubah pengaturan situs.');
    }

    // PUBLIC
    public function mediaShow(string $path)
    {
        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');
        abort_unless($clean !== '' && Storage::disk('public')->exists($clean), 404);

        return Storage::disk('public')->response($clean, null, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function publicBerita(Request $request)
    {
        $q = Post::where('is_published', true)->latest();
        if ($request->filled('kategori')) {
            $q->where('kategori', $request->kategori);
        }
        $posts = $q->paginate(9)->withQueryString();

        return view('pages.berita', compact('posts'));
    }

    public function publicBeritaShow(string $slug)
    {
        $post = Post::where('slug', $slug)->where('is_published', true)->firstOrFail();

        return view('pages.berita-show', compact('post'));
    }

    public function publicGaleri()
    {
        $galleries = Gallery::latest()->paginate(12);

        return view('pages.galeri', compact('galleries'));
    }

    // ADMIN: BERITA / PENGUMUMAN / AGENDA
    public function adminPostsIndex()
    {
        $this->authorizeManage();
        $posts = Post::latest()->paginate(15);

        return view('admin.konten.posts', compact('posts'));
    }

    public function adminPostsStore(Request $request)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'in:berita,pengumuman,agenda'],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'konten' => ['required', 'string'],
            'tanggal_acara' => ['nullable', 'date'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($data['judul']).'-'.Str::lower(Str::random(5));
        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $gambarPath = $this->images->storeAsWebp($request->file('gambar'), 'posts', 'public', 1200, 82)['path'];
        }

        $post = Post::create([
            'judul' => $data['judul'],
            'slug' => $slug,
            'kategori' => $data['kategori'],
            'ringkasan' => $data['ringkasan'] ?? Str::limit(strip_tags($data['konten']), 160),
            'konten' => $data['konten'],
            'gambar_path' => $gambarPath,
            'tanggal_acara' => $data['tanggal_acara'] ?? null,
            'is_published' => $request->boolean('is_published', true),
            'dibuat_oleh' => Auth::id(),
        ]);

        ActivityLog::record('post_create', "Konten dibuat: {$post->judul}", $post);

        return back()->with('success', 'Konten publik berhasil disimpan.');
    }

    public function adminPostsEdit(Post $post)
    {
        $this->authorizeManage();
        return view('admin.konten.post-edit', compact('post'));
    }

    public function adminPostsUpdate(Request $request, Post $post)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'in:berita,pengumuman,agenda'],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'konten' => ['required', 'string'],
            'tanggal_acara' => ['nullable', 'date'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $gambarPath = $post->gambar_path;
        if ($request->boolean('remove_gambar') && $gambarPath) {
            Storage::disk('public')->delete($gambarPath);
            $gambarPath = null;
        }
        if ($request->hasFile('gambar')) {
            if ($gambarPath) {
                Storage::disk('public')->delete($gambarPath);
            }
            $gambarPath = $this->images->storeAsWebp($request->file('gambar'), 'posts', 'public', 1200, 82)['path'];
        }

        $post->update([
            'judul' => $data['judul'],
            'kategori' => $data['kategori'],
            'ringkasan' => ! empty($data['ringkasan']) ? $data['ringkasan'] : Str::limit(strip_tags($data['konten']), 160),
            'konten' => $data['konten'],
            'gambar_path' => $gambarPath,
            'tanggal_acara' => $data['tanggal_acara'] ?? null,
            'is_published' => $request->boolean('is_published'),
        ]);

        ActivityLog::record('post_update', "Konten diperbarui: {$post->judul}", $post);

        return redirect()->route('admin.posts.index')->with('success', 'Konten publik berhasil diperbarui.');
    }

    public function adminPostsDestroy(Post $post)
    {
        $this->authorizeManage();
        if ($post->gambar_path && Storage::disk('public')->exists($post->gambar_path)) {
            Storage::disk('public')->delete($post->gambar_path);
        }
        $post->delete();

        return back()->with('success', 'Konten dihapus.');
    }

    // ADMIN: GALERI
    public function adminGaleriIndex()
    {
        $this->authorizeManage();
        $galleries = Gallery::latest()->paginate(15);

        return view('admin.konten.galeri', compact('galleries'));
    }

    public function adminGaleriStore(Request $request)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kegiatan' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'tanggal' => ['nullable', 'date'],
            'gambar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $stored = $this->images->storeAsWebp($request->file('gambar'), 'galeri', 'public', 1200, 82);
        $g = Gallery::create([
            'judul' => $data['judul'],
            'kegiatan' => $data['kegiatan'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'gambar_path' => $stored['path'],
            'tanggal' => $data['tanggal'] ?? now()->toDateString(),
            'dibuat_oleh' => Auth::id(),
        ]);

        ActivityLog::record('galeri_create', "Foto galeri diunggah: {$g->judul}", $g);

        return back()->with('success', 'Foto galeri berhasil diunggah dan dikompresi ke WebP.');
    }

    public function adminGaleriDestroy(Gallery $gallery)
    {
        $this->authorizeManage();
        if (Storage::disk('public')->exists($gallery->gambar_path)) {
            Storage::disk('public')->delete($gallery->gambar_path);
        }
        $gallery->delete();

        return back()->with('success', 'Foto galeri dihapus.');
    }

    // ADMIN: PENGATURAN SITUS
    public function adminSettingsEdit()
    {
        $this->authorizeRootAdmin();
        $settings = [
            'name' => config('school.name'),
            'short_name' => config('school.short_name'),
            'address' => config('school.address'),
            'phone' => config('school.phone'),
            'email' => config('school.email'),
            'bkk_email' => config('school.bkk_email'),
            'tahun_ajaran' => config('school.tahun_ajaran'),
            'logo_path' => config('school.logo_path'),
            'bkk_logo_path' => config('school.bkk_logo_path'),
            'visi' => config('school.visi'),
            'misi' => config('school.misi'),
            'struktur_pengurus' => config('school.struktur_pengurus'),
        ];

        return view('admin.konten.settings', compact('settings'));
    }

    public function adminSettingsUpdate(Request $request)
    {
        $this->authorizeRootAdmin();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'bkk_email' => ['nullable', 'email', 'max:255'],
            'tahun_ajaran' => ['required', 'string', 'max:50'],
            'visi' => ['nullable', 'string', 'max:2000'],
            'misi' => ['nullable', 'string', 'max:3000'],
            'struktur_pengurus' => ['nullable', 'string', 'max:3000'],
            'logo_sekolah' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'logo_bkk' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        foreach (['name', 'short_name', 'address', 'phone', 'email', 'bkk_email', 'tahun_ajaran', 'visi', 'misi', 'struktur_pengurus'] as $key) {
            SiteSetting::setValue($key, $data[$key] ?? null);
            config(["school.{$key}" => $data[$key] ?? null]);
        }

        $logoMappings = [
            'logo_sekolah' => ['setting' => 'logo_path', 'remove' => 'remove_logo_sekolah'],
            'logo_bkk' => ['setting' => 'bkk_logo_path', 'remove' => 'remove_logo_bkk'],
        ];

        foreach ($logoMappings as $inputName => $cfg) {
            $settingKey = $cfg['setting'];
            $oldPath = SiteSetting::getValue($settingKey);

            if ($request->boolean($cfg['remove'])) {
                if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
                SiteSetting::setValue($settingKey, null);
                config(["school.{$settingKey}" => null]);
                $oldPath = null;
            }

            if ($request->hasFile($inputName)) {
                $stored = $this->images->storeAsWebp($request->file($inputName), 'logos', 'public', 400, 90);
                if ($oldPath && $oldPath !== $stored['path'] && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
                SiteSetting::setValue($settingKey, $stored['path']);
                config(["school.{$settingKey}" => $stored['path']]);
            }
        }

        ActivityLog::record('settings_update', 'Pengaturan situs, logo, dan identitas sekolah diperbarui.');

        return back()->with('success', 'Pengaturan situs dan logo berhasil disimpan.');
    }
}
