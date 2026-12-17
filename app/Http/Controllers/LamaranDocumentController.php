<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Lamaran;
use App\Models\LamaranDocument;
use App\Notifications\BkkNotification;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LamaranDocumentController extends Controller
{
    public function __construct(private ImageService $images) {}

    public function requestDocuments(Request $request, Lamaran $lamaran)
    {
        $lamaran->load(['lowongan.perusahaan', 'alumni.user']);
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan && $lamaran->lowongan?->perusahaan_id === $perusahaan->id, 403);
        abort_unless($lamaran->status === 'diterima', 403, 'Permintaan berkas pendukung hanya tersedia untuk pelamar yang sudah berstatus Diterima.');

        $data = $request->validate([
            'preset_berkas' => ['nullable', 'array'],
            'preset_berkas.*' => ['string', 'max:150'],
            'berkas_tambahan' => ['nullable', 'string', 'max:1000'],
            'batas_waktu' => ['nullable', 'date'],
            'instruksi' => ['nullable', 'string', 'max:1000'],
        ]);

        $names = collect($data['preset_berkas'] ?? [])
            ->map(fn ($n) => trim((string) $n))
            ->filter();

        if (! empty($data['berkas_tambahan'])) {
            $extras = preg_split('/[\r\n,]+/', $data['berkas_tambahan']);
            foreach ($extras as $extra) {
                $clean = trim($extra);
                if ($clean !== '') {
                    $names->push($clean);
                }
            }
        }

        $names = $names->unique()->values();
        if ($names->isEmpty()) {
            return back()->with('error', 'Pilih minimal satu jenis berkas atau ketik nama berkas yang diminta.');
        }

        $added = 0;
        foreach ($names as $docName) {
            $exists = LamaranDocument::where('lamaran_id', $lamaran->id)
                ->whereRaw('LOWER(nama_berkas) = ?', [mb_strtolower($docName)])
                ->exists();
            if ($exists) {
                continue;
            }
            LamaranDocument::create([
                'lamaran_id' => $lamaran->id,
                'requested_by' => Auth::id(),
                'nama_berkas' => $docName,
                'instruksi' => $data['instruksi'] ?? null,
                'batas_waktu' => $data['batas_waktu'] ?? null,
                'status' => 'diminta',
            ]);
            $added++;
        }

        if ($added > 0 && $lamaran->alumni?->user) {
            $lamaran->alumni->user->notify(new BkkNotification(
                'Permintaan Berkas Pendukung Onboarding',
                "{$perusahaan->nama_perusahaan} meminta {$added} berkas pendukung untuk lamaran '{$lamaran->lowongan->judul}'.",
                route('alumni.lamaran'),
                'info'
            ));
        }

        ActivityLog::record('minta_berkas_onboarding', "{$perusahaan->nama_perusahaan} meminta {$added} berkas pendukung dari ".($lamaran->alumni->user->name ?? 'alumni').'.', $lamaran);

        return back()->with('success', $added > 0 ? "{$added} permintaan berkas pendukung berhasil dikirim ke alumni." : 'Semua berkas yang dipilih sudah pernah diminta.');
    }

    public function uploadDocument(Request $request, LamaranDocument $document)
    {
        $document->load(['lamaran.lowongan.perusahaan.user', 'lamaran.alumni.user', 'requester']);
        $alumni = Auth::user()->alumni;
        abort_unless($alumni && $document->lamaran?->alumni_id === $alumni->id, 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $file = $request->file('file');
        if ($document->file_path && Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $stored = $this->images->storeAsWebp($file, 'onboarding/'.$document->lamaran_id, 'local', 1400, 82);
            $path = $stored['path'];
            $orig = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.webp';
        } else {
            $path = $file->store('onboarding/'.$document->lamaran_id, 'local');
            $orig = $file->getClientOriginalName();
        }

        $document->update([
            'file_path' => $path,
            'file_asli' => $orig,
            'status' => 'diunggah',
            'uploaded_at' => now(),
        ]);

        $alumniName = Auth::user()->name ?? 'Alumni';
        $notifUrl = route('perusahaan.lamaran.cv', $document->lamaran).'#berkas-pendukung';
        $recipients = collect([
            $document->lamaran->lowongan?->perusahaan?->user,
            $document->requester,
        ])->filter()->unique('id');

        foreach ($recipients as $recipient) {
            $recipient->notify(new BkkNotification(
                'Berkas Pendukung Diunggah Alumni',
                "{$alumniName} mengunggah berkas '{$document->nama_berkas}' untuk '{$document->lamaran->lowongan?->judul}'.",
                $notifUrl,
                'info'
            ));
        }

        ActivityLog::record('unggah_berkas_onboarding', "{$alumniName} mengunggah berkas {$document->nama_berkas}.", $document);

        return back()->with('success', "Berkas '{$document->nama_berkas}' berhasil diunggah dan dikirim ke perekrut.");
    }

    public function reviewDocument(Request $request, LamaranDocument $document)
    {
        $document->load(['lamaran.lowongan.perusahaan', 'lamaran.alumni.user']);
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan && $document->lamaran?->lowongan?->perusahaan_id === $perusahaan->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:disetujui,revisi,diminta'],
            'catatan_perekrut' => ['nullable', 'string', 'max:500'],
        ]);

        $document->update([
            'status' => $data['status'],
            'catatan_perekrut' => $data['catatan_perekrut'] ?? null,
            'reviewed_at' => now(),
        ]);

        if ($document->lamaran->alumni?->user) {
            $statusWord = $data['status'] === 'disetujui' ? 'disetujui' : 'perlu revisi / unggah ulang';
            $document->lamaran->alumni->user->notify(new BkkNotification(
                'Pembaruan Berkas Pendukung',
                "Berkas '{$document->nama_berkas}' Anda pada {$perusahaan->nama_perusahaan} {$statusWord}.",
                route('alumni.lamaran'),
                $data['status'] === 'disetujui' ? 'success' : 'warning'
            ));
        }

        return back()->with('success', "Status berkas '{$document->nama_berkas}' diperbarui.");
    }

    public function destroyDocument(LamaranDocument $document)
    {
        $document->load(['lamaran.lowongan']);
        $perusahaan = Auth::user()->resolvePerusahaan();
        abort_unless($perusahaan && $document->lamaran?->lowongan?->perusahaan_id === $perusahaan->id, 403);

        if ($document->file_path && Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }
        $nama = $document->nama_berkas;
        $document->delete();

        return back()->with('success', "Permintaan & berkas '{$nama}' dihapus.");
    }

    public function deleteUploadedFile(LamaranDocument $document)
    {
        $document->load(['lamaran']);
        $alumni = Auth::user()->alumni;
        abort_unless($alumni && $document->lamaran?->alumni_id === $alumni->id, 403);

        if ($document->file_path && Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }

        $document->update([
            'file_path' => null,
            'file_asli' => null,
            'status' => 'diminta',
            'uploaded_at' => null,
        ]);

        return back()->with('success', "File berkas '{$document->nama_berkas}' berhasil dihapus dari server.");
    }

    public function download(LamaranDocument $document)
    {
        $this->authorizeRead($document);

        return Storage::disk('local')->download($document->file_path, $document->file_asli ?: 'berkas-pendukung');
    }

    public function preview(LamaranDocument $document)
    {
        $this->authorizeRead($document);

        return Storage::disk('local')->response($document->file_path, $document->file_asli ?: 'berkas-pendukung', [
            'Content-Disposition' => 'inline; filename="'.addslashes($document->file_asli ?: basename($document->file_path)).'"',
        ]);
    }

    private function authorizeRead(LamaranDocument $document): void
    {
        $document->load(['lamaran.lowongan']);
        $user = Auth::user();
        $isOwner = $user->alumni && $document->lamaran?->alumni_id === $user->alumni->id;
        $isCompany = ($p = $user->resolvePerusahaan()) && $document->lamaran?->lowongan?->perusahaan_id === $p->id;
        $isAdmin = $user->hasAnyRole(['admin', 'staff_bkk']);

        abort_unless($isOwner || $isCompany || $isAdmin, 403);
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);
    }
}
