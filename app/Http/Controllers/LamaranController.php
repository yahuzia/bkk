<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Notifications\BkkNotification;
use Illuminate\Support\Facades\Auth;

class LamaranController extends Controller
{
    public function store(Lowongan $lowongan)
    {
        $user = Auth::user();
        $alumni = $user->alumni;
        abort_unless($alumni, 403, 'Hanya alumni yang dapat melamar.');

        if ($lowongan->status !== 'aktif') {
            return back()->with('error', 'Lowongan ini tidak aktif.');
        }
        if ($lowongan->batas_lamaran && $lowongan->batas_lamaran->endOfDay()->isPast()) {
            return back()->with('error', 'Batas lamaran sudah lewat.');
        }

        $alumni->load(['jurusan', 'sertifikats']);
        $cvSnapshot = [
            'nama' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'jurusan' => $alumni->jurusan?->nama,
            'tahun_lulus' => $alumni->tahun_lulus,
            'keahlian' => $alumni->keahlian ?? [],
            'sertifikats' => $alumni->sertifikats->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'penerbit' => $s->penerbit,
                'tahun' => $s->tahun,
                'nomor' => $s->nomor,
            ])->values()->all(),
            'disimpan_pada' => now()->toIso8601String(),
        ];

        $lamaran = Lamaran::firstOrCreate(
            ['lowongan_id' => $lowongan->id, 'alumni_id' => $alumni->id],
            ['status' => 'dikirim', 'cv_snapshot' => $cvSnapshot]
        );

        if ($lamaran->wasRecentlyCreated) {
            ActivityLog::record('lamar', 'Melamar lowongan: '.$lowongan->judul, $lamaran);
            if ($lowongan->perusahaan?->user) {
                $lowongan->perusahaan->user->notify(new BkkNotification(
                    'Pelamar Baru',
                    "{$user->name} melamar ke lowongan '{$lowongan->judul}'.",
                    route('perusahaan.lowongan.pelamar', $lowongan),
                    'info'
                ));
            }

            return back()->with('success', 'Lamaran berhasil dikirim beserta CV dan daftar sertifikat Anda.');
        }

        return back()->with('error', 'Anda sudah melamar lowongan ini.');
    }

    public function indexSaya()
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 404);
        $lamarans = Lamaran::with(['lowongan.perusahaan', 'documents'])->where('alumni_id', $alumni->id)->latest()->get();

        return view('alumni.lamaran', compact('lamarans'));
    }
}
