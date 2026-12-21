<?php

namespace App\Http\Controllers;

use App\Services\TalentMatcherService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CvController extends Controller
{
    public function show(Request $request, TalentMatcherService $matcher)
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 404);
        $alumni->load(['user', 'jurusan', 'sertifikats']);

        $selectedSertifikats = $this->resolveSelectedCertificates($request, $alumni->sertifikats);
        $template = $this->resolveTemplate($request);
        $cvAdvisor = $matcher->adviseCv($alumni);

        return view('alumni.cv', compact('alumni', 'selectedSertifikats', 'template', 'cvAdvisor'));
    }

    public function download(Request $request)
    {
        $alumni = Auth::user()->alumni;
        abort_unless($alumni, 404);
        $alumni->load(['user', 'jurusan', 'sertifikats']);

        $selectedSertifikats = $this->resolveSelectedCertificates($request, $alumni->sertifikats);
        $template = $this->resolveTemplate($request);
        $safeName = preg_replace('/[^A-Za-z0-9\-]/', '_', $alumni->user->name ?? 'alumni');

        if ($request->query('format') === 'html') {
            $html = view('alumni.cv-pdf', compact('alumni', 'selectedSertifikats', 'template'))->render();

            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="CV-'.$safeName.'.html"',
            ]);
        }

        $pdf = Pdf::loadView('alumni.cv-pdf', compact('alumni', 'selectedSertifikats', 'template'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('CV-'.$safeName.'-'.$template.'.pdf');
    }

    private function resolveTemplate(Request $request): string
    {
        return $request->query('template') === 'deskriptif' ? 'deskriptif' : 'profesional';
    }

    private function resolveSelectedCertificates(Request $request, Collection $all): Collection
    {
        $ids = $request->input('sertifikat_ids');
        $orders = $request->input('urutan', []);

        $filtered = is_array($ids)
            ? $all->whereIn('id', array_map('intval', $ids))
            : $all;

        return $filtered->sortBy(function ($s) use ($orders) {
            return (int) ($orders[$s->id] ?? 999);
        })->values();
    }
}
