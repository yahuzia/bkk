<?php

namespace App\Http\Controllers;

use App\Models\TracerInvitation;
use App\Models\TracerResponse;
use Illuminate\Http\Request;

class TracerPublicController extends Controller
{
    public function show(string $token)
    {
        $inv = TracerInvitation::where('token', $token)->with(['period.questions', 'alumni.user', 'alumni.jurusan', 'responses'])->firstOrFail();
        $period = $inv->period;
        if (! $period->is_active) {
            return view('tracer.closed', compact('period', 'inv'));
        }
        $questions = $period->questions;
        $answers = $inv->responses->pluck('jawaban', 'tracer_question_id')->all();

        return view('tracer.fill', compact('inv', 'period', 'questions', 'answers'));
    }

    public function submit(Request $request, string $token)
    {
        $inv = TracerInvitation::where('token', $token)->with(['period.questions', 'alumni'])->firstOrFail();
        $period = $inv->period;
        abort_unless($period->is_active, 403, 'Periode tracer tidak aktif.');

        $isDraft = $request->input('action') === 'draft';

        $statusQuestion = $period->questions->firstWhere('is_status_question', true)
            ?? $period->questions->firstWhere('bagian', 'Status')
            ?? $period->questions->firstWhere('bagian', 'A. Status Lulusan (BMW)')
            ?? $period->questions->firstWhere('pertanyaan', 'Status Anda saat ini?')
            ?? $period->questions->first();

        $selectedStatusRaw = $statusQuestion ? strtolower(trim((string) $request->input('q_'.$statusQuestion->id))) : '';
        $selectedStatus = $this->resolveStatusSlug($selectedStatusRaw);

        $rules = [];
        foreach ($period->questions as $q) {
            $applies = is_null($q->untuk_status) || $q->untuk_status === '' || $q->untuk_status === $selectedStatus;
            $rules['q_'.$q->id] = (! $isDraft && $q->wajib && $applies) ? ['required'] : ['nullable'];
            $rules['q_'.$q->id][] = $q->tipe === 'number' ? 'numeric' : 'string';
            $rules['q_'.$q->id][] = 'max:2000';
        }
        $validated = $request->validate($rules);

        $savedAnswers = [];
        foreach ($period->questions as $q) {
            $applies = is_null($q->untuk_status) || $q->untuk_status === '' || $q->untuk_status === $selectedStatus;
            $val = $applies ? ($validated['q_'.$q->id] ?? null) : null;
            TracerResponse::updateOrCreate(
                ['tracer_invitation_id' => $inv->id, 'tracer_question_id' => $q->id],
                ['jawaban' => $val]
            );
            $savedAnswers[$q->id] = $val;
        }

        if ($isDraft) {
            return back()->with('success', 'Draft jawaban berhasil disimpan. Anda dapat melanjutkan pengisian kapan saja melalui tautan yang sama.');
        }

        if ($inv->alumni) {
            $alumniUpdate = [];
            if ($selectedStatus) {
                $alumniUpdate['status'] = $selectedStatus;
            }
            foreach ($period->questions as $q) {
                $ans = trim((string) ($savedAnswers[$q->id] ?? ''));
                if ($ans === '') {
                    continue;
                }
                $lowerQ = strtolower($q->pertanyaan);
                if (str_contains($lowerQ, 'kesesuaian') || str_contains($lowerQ, 'keselarasan')) {
                    continue;
                }
                if (str_contains($lowerQ, 'nama perusahaan') || str_contains($lowerQ, 'tempat kerja')) {
                    $alumniUpdate['nama_perusahaan'] = $ans;
                } elseif (str_contains($lowerQ, 'posisi') || str_contains($lowerQ, 'jabatan')) {
                    $alumniUpdate['posisi'] = $ans;
                    $alumniUpdate['pekerjaan'] = $ans;
                } elseif (str_contains($lowerQ, 'nama perguruan tinggi')) {
                    $alumniUpdate['nama_pt'] = $ans;
                } elseif (str_contains($lowerQ, 'program studi') || str_contains($lowerQ, 'jurusan kuliah')) {
                    $alumniUpdate['jurusan_pt'] = $ans;
                } elseif (str_contains($lowerQ, 'nama usaha')) {
                    $alumniUpdate['nama_perusahaan'] = $ans;
                    $alumniUpdate['pekerjaan'] = 'Wirausaha';
                }
            }
            if (! empty($alumniUpdate)) {
                $inv->alumni->update($alumniUpdate);
            }
        }

        $inv->update(['filled_at' => now()]);

        return redirect()->route('tracer.thanks', $inv->token)->with('success', 'Terima kasih, jawaban tracer study Anda tersimpan.');
    }

    public function thanks(string $token)
    {
        $inv = TracerInvitation::where('token', $token)->with(['period', 'alumni.user'])->firstOrFail();

        return view('tracer.thanks', compact('inv'));
    }

    private function resolveStatusSlug(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }
        if (str_contains($raw, 'belum')) {
            return 'belum_bekerja';
        }
        if (str_contains($raw, 'wirausaha')) {
            return 'wirausaha';
        }
        if (str_contains($raw, 'kuliah') || str_contains($raw, 'studi')) {
            return 'kuliah';
        }
        if (str_contains($raw, 'bekerja')) {
            return 'bekerja';
        }
        if (str_contains($raw, 'lain')) {
            return 'lainnya';
        }

        return null;
    }
}
