<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\JobFairApplication;
use App\Models\JobFairCompany;
use App\Models\Lowongan;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TalentMatcherService
{
    private const STOPWORDS = [
        'yang', 'dan', 'atau', 'di', 'ke', 'dari', 'untuk', 'dengan', 'pada', 'oleh', 'dalam',
        'adalah', 'sebagai', 'lulusan', 'smk', 'jurusan', 'menguasai', 'bisa', 'dapat', 'mampu',
        'memiliki', 'punya', 'pengalaman', 'bidang', 'area', 'domisili', 'lokasi', 'kota',
        'minimal', 'maksimal', 'tahun', 'usia', 'siap', 'kerja', 'bekerja', 'dibutuhkan',
        'dicari', 'kualifikasi', 'syarat', 'posisi', 'bagian', 'sertifikat', 'kompetensi',
        'the', 'and', 'for', 'with', 'able', 'good', 'skill', 'skills', 'diutamakan', 'lebih',
    ];

    public function match(array $criteria = []): Collection
    {
        /** @var Lowongan|null $lowongan */
        $lowongan = $criteria['lowongan'] ?? null;
        $rawQuery = trim((string) ($criteria['q'] ?? ''));
        $explicitJurusanId = ! empty($criteria['jurusan_id']) ? (int) $criteria['jurusan_id'] : null;
        $explicitCity = trim((string) ($criteria['kota'] ?? ''));
        $statusFilter = $criteria['status'] ?? null;
        $tahunFilter = ! empty($criteria['tahun_lulus']) ? (int) $criteria['tahun_lulus'] : null;
        $onlyCertified = (bool) ($criteria['hanya_sertifikat'] ?? false);
        $prioritizeUnplaced = (bool) ($criteria['prioritize_unplaced'] ?? false);

        $matchCriteria = $this->buildLowonganMatchCriteria($lowongan, $rawQuery, $explicitJurusanId, $explicitCity);
        $keywords = $matchCriteria['keywords'];
        $typedKeywords = $matchCriteria['typed_keywords'];
        $targetJurusanId = $matchCriteria['jurusan_id'];
        $targetCity = $matchCriteria['city'];

        $query = Alumni::with([
            'user:id,name,email,phone,is_active',
            'jurusan:id,kode,nama',
            'sertifikats:id,alumni_id,nama,jenis,penerbit',
        ])->withCount(['lamarans', 'recommendations'])
            ->whereHas('user', fn ($u) => $u->where('is_active', true));

        if ($explicitJurusanId) {
            $query->where('jurusan_id', $explicitJurusanId);
        }
        if ($statusFilter && $statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }
        if ($tahunFilter) {
            $query->where('tahun_lulus', $tahunFilter);
        }
        if ($onlyCertified) {
            $query->has('sertifikats');
        }

        $limit = (empty($typedKeywords) && ! $explicitJurusanId && ! $statusFilter && ! $tahunFilter) ? 400 : 1200;

        $candidates = $query
            ->orderByRaw("CASE WHEN status = 'belum_bekerja' THEN 0 WHEN is_siswa_kelas_12 = 1 THEN 1 ELSE 2 END")
            ->latest('id')
            ->limit($limit)
            ->get();

        $results = collect();
        foreach ($candidates as $alumni) {
            $scored = $this->scoreCandidate(
                $alumni,
                $keywords,
                $typedKeywords,
                $targetJurusanId,
                $targetCity
            );

            // Jika HRD mengetik kualifikasi bebas, saring kandidat yang sama sekali tidak punya kecocokan kata kunci/nama/kota/jurusan
            if (! empty($typedKeywords) && empty($scored['matched_typed']) && ! $scored['name_matched']) {
                continue;
            }

            $alumni->match_score = $scored['score'];
            $alumni->match_reasons = $scored['reasons'];
            $alumni->matched_keywords = $scored['matched_keywords'];
            $alumni->referral_exposure = (int) ($alumni->lamarans_count ?? 0) + (int) ($alumni->recommendations_count ?? 0);
            $results->push($alumni);
        }

        return $results->sort(function (Alumni $a, Alumni $b) use ($prioritizeUnplaced) {
            if ($prioritizeUnplaced) {
                $aQualified = ($a->match_score ?? 0) >= 50 ? 1 : 0;
                $bQualified = ($b->match_score ?? 0) >= 50 ? 1 : 0;
                if ($aQualified !== $bQualified) {
                    return $bQualified <=> $aQualified;
                }

                $aFresh = (($a->referral_exposure ?? 0) === 0 && $a->status === 'belum_bekerja') ? 1 : 0;
                $bFresh = (($b->referral_exposure ?? 0) === 0 && $b->status === 'belum_bekerja') ? 1 : 0;
                if ($aFresh !== $bFresh) {
                    return $bFresh <=> $aFresh;
                }

                if (($a->referral_exposure ?? 0) !== ($b->referral_exposure ?? 0)) {
                    return ($a->referral_exposure ?? 0) <=> ($b->referral_exposure ?? 0);
                }
            }

            if ($a->match_score !== $b->match_score) {
                return $b->match_score <=> $a->match_score;
            }

            return $b->sertifikats->count() <=> $a->sertifikats->count();
        })->values();
    }

    /**
     * Susun kata kunci, jurusan, dan kota target dari lowongan maupun input pencarian manual.
     */
    public function buildLowonganMatchCriteria(
        ?Lowongan $lowongan,
        string $rawQuery = '',
        ?int $explicitJurusanId = null,
        string $explicitCity = ''
    ): array {
        $combinedText = trim($rawQuery);
        if ($lowongan) {
            $combinedText = trim($rawQuery . ' ' . $lowongan->judul . ' ' . $lowongan->kualifikasi . ' ' . $lowongan->deskripsi);
        }

        return [
            'keywords' => $this->extractKeywords($combinedText),
            'typed_keywords' => $this->extractKeywords($rawQuery),
            'jurusan_id' => $explicitJurusanId ?: ($lowongan?->jurusan_id ? (int) $lowongan->jurusan_id : null),
            'city' => trim($explicitCity !== '' ? $explicitCity : (string) ($lowongan?->lokasi ?? '')),
        ];
    }

    /**
     * Hitung skor kecocokan CV seorang alumni/siswa terhadap satu lowongan kerja.
     */
    public function scoreAlumniAgainstLowongan(Alumni $alumni, Lowongan $lowongan, bool $forJobCard = false): array
    {
        $alumni->loadMissing(['jurusan', 'sertifikats']);
        $criteria = $this->buildLowonganMatchCriteria($lowongan);

        return $this->scoreCandidate(
            $alumni,
            $criteria['keywords'],
            [],
            $criteria['jurusan_id'],
            $criteria['city'],
            $forJobCard
        );
    }

    /**
     * Tempelkan match_score dan match_reasons ke koleksi lowongan untuk alumni/siswa terkait.
     */
    public function scoreJobsForAlumni(Alumni $alumni, Collection $jobs): Collection
    {
        $alumni->loadMissing(['jurusan', 'sertifikats']);

        foreach ($jobs as $job) {
            $scored = $this->scoreAlumniAgainstLowongan($alumni, $job, true);
            $job->match_score = $scored['score'];
            $job->match_reasons = $scored['reasons'];
        }

        return $jobs;
    }

    /**
     * Bangun representasi Lowongan dari stan Job Fair agar konsisten dengan rumus pencocokan CV.
     */
    private function buildBoothReferenceLowongan(JobFairCompany $company): Lowongan
    {
        if ($company->lowongan) {
            return $company->lowongan;
        }

        return new Lowongan([
            'judul' => (string) ($company->posisi_dibuka ?: 'Lowongan Stan Job Fair'),
            'kualifikasi' => (string) ($company->posisi_dibuka ?? ''),
            'deskripsi' => (string) ($company->posisi_dibuka ?? ''),
            'lokasi' => (string) ($company->perusahaan?->kota ?? ''),
        ]);
    }

    /**
     * Tempelkan match_score & match_reasons ke daftar stan Job Fair untuk siswa/alumni.
     */
    public function scoreBoothsForAlumni(Alumni $alumni, Collection $booths): Collection
    {
        $alumni->loadMissing(['jurusan', 'sertifikats']);

        foreach ($booths as $booth) {
            $ref = $this->buildBoothReferenceLowongan($booth);
            $scored = $this->scoreAlumniAgainstLowongan($alumni, $ref, true);
            $booth->match_score = $scored['score'];
            $booth->match_reasons = $scored['reasons'];
        }

        return $booths;
    }

    /**
     * Hitung kecocokan pelamar stan Job Fair (alumni dari CV, umum dari keahlian/pendidikan/CV).
     */
    public function scoreBoothApplication(JobFairApplication $app, JobFairCompany $company): array
    {
        $ref = $this->buildBoothReferenceLowongan($company);

        if (! $app->is_umum && $app->alumni) {
            return $this->scoreAlumniAgainstLowongan($app->alumni, $ref, true);
        }

        $p = $app->participant;
        if (! $p) {
            return ['score' => 0, 'reasons' => []];
        }

        $criteria = $this->buildLowonganMatchCriteria($ref);
        $keywords = $criteria['keywords'];
        $corpus = Str::lower(trim(implode(' ', array_filter([
            $p->umum_keahlian ?? '',
            $p->umum_pendidikan ?? '',
            $p->umum_asal_sekolah ?? '',
            $app->posisi_dilamar ?? '',
        ]))));

        $score = 20; // Baseline peserta umum aktif di stan
        $maxPossible = 40; // Baseline (20) + CV terlampir (20)
        $reasons = [];

        if ($p->umum_cv_path) {
            $score += 20;
            $reasons[] = 'CV terlampir';
        }

        if (! empty($keywords)) {
            $maxPossible += 60;
            $matched = [];
            foreach ($keywords as $kw) {
                if (str_contains($corpus, $kw)) {
                    $matched[] = $kw;
                }
            }
            $score += (int) round((count($matched) / count($keywords)) * 60);
            if (! empty($matched)) {
                $reasons[] = 'Kata kunci: ' . implode(', ', array_slice($matched, 0, 4));
            }
        }

        return [
            'score' => min(100, (int) round(($score / max(1, $maxPossible)) * 100)),
            'reasons' => $reasons,
        ];
    }

    /**
     * #2 Smart Verifikasi & Deteksi Duplikat Alumni ("Lupa NIS/NISN").
     * Menghasilkan saran pencocokan >= 60% tanpa melakukan penggabungan otomatis.
     */
    public function findVerificationSuggestions(Collection $unverifiedAlumnis, ?int $kaprogJurusanId = null): array
    {
        if ($unverifiedAlumnis->isEmpty()) {
            return [];
        }

        $verifiedPool = Alumni::with(['user:id,name,email,phone', 'jurusan:id,kode,nama'])
            ->where(function ($q) {
                $q->where('perlu_verifikasi_bkk', false)
                    ->orWhereNotNull('nis')
                    ->orWhereNotNull('nisn');
            })
            ->when($kaprogJurusanId, fn ($q) => $q->where('jurusan_id', $kaprogJurusanId))
            ->whereHas('user', fn ($u) => $u->where('is_active', true))
            ->limit(1500)
            ->get();

        $suggestions = [];
        foreach ($unverifiedAlumnis as $src) {
            $srcName = $this->normalizePersonName($src->user?->name ?? '');
            if ($srcName === '') {
                continue;
            }
            $srcPhone = substr(preg_replace('/\D/', '', (string) ($src->user?->phone ?? '')), -8);
            $srcDob = optional($src->tanggal_lahir)->format('Y-m-d');

            $bestCandidate = null;
            $bestScore = 0;
            $bestReasons = [];

            foreach ($verifiedPool as $cand) {
                if ($cand->id === $src->id) {
                    continue;
                }
                $candName = $this->normalizePersonName($cand->user?->name ?? '');
                if ($candName === '') {
                    continue;
                }

                similar_text($srcName, $candName, $namePct);
                if ($namePct < 55) {
                    continue;
                }

                $conf = (int) round(($namePct / 100) * 55);
                $reasons = ['Kemiripan nama ' . (int) round($namePct) . '%'];

                if ($src->jurusan_id && (int) $src->jurusan_id === (int) $cand->jurusan_id) {
                    $conf += 15;
                    $reasons[] = 'Jurusan sama (' . ($cand->jurusan?->kode ?? '-') . ')';
                }
                if ($src->tahun_lulus && (int) $src->tahun_lulus === (int) $cand->tahun_lulus) {
                    $conf += 15;
                    $reasons[] = 'Angkatan ' . $cand->tahun_lulus;
                }
                if ($srcDob && $cand->tanggal_lahir && $srcDob === $cand->tanggal_lahir->format('Y-m-d')) {
                    $conf += 20;
                    $reasons[] = 'Tgl lahir sama';
                }
                $candPhone = substr(preg_replace('/\D/', '', (string) ($cand->user?->phone ?? '')), -8);
                if (strlen($srcPhone) >= 7 && $srcPhone === $candPhone) {
                    $conf += 20;
                    $reasons[] = 'No. HP sama';
                }

                $conf = min(100, $conf);
                if ($conf >= 60 && $conf > $bestScore) {
                    $bestScore = $conf;
                    $bestCandidate = $cand;
                    $bestReasons = $reasons;
                }
            }

            if ($bestCandidate) {
                $suggestions[$src->id] = [
                    'candidate' => $bestCandidate,
                    'confidence' => $bestScore,
                    'reasons' => $bestReasons,
                ];
            }
        }

        return $suggestions;
    }

    /**
     * #3 Smart CV Advisor: ukur skor kesiapan CV dan beri saran kata kunci keahlian yang dicari industri.
     */
    public function adviseCv(Alumni $alumni): array
    {
        $alumni->loadMissing(['jurusan', 'sertifikats', 'user']);

        $activeJobs = Lowongan::aktif()
            ->when($alumni->jurusan_id, fn ($q) => $q->where(fn ($w) => $w->where('jurusan_id', $alumni->jurusan_id)->orWhereNull('jurusan_id')))
            ->latest()
            ->take(60)
            ->get(['judul', 'kualifikasi', 'deskripsi']);

        $freq = [];
        foreach ($activeJobs as $job) {
            $kws = $this->extractKeywords($job->judul . ' ' . $job->kualifikasi . ' ' . $job->deskripsi);
            foreach ($kws as $kw) {
                $freq[$kw] = ($freq[$kw] ?? 0) + 1;
            }
        }
        arsort($freq);
        $topDemand = array_slice(array_keys($freq), 0, 8);

        $cvCorpus = Str::lower(trim(implode(' ', array_filter([
            $alumni->jurusan?->nama ?? '',
            $alumni->jurusan?->kode ?? '',
            $alumni->keahlian_text,
            implode(' ', (array) ($alumni->pengalaman ?? [])),
            $alumni->pekerjaan ?? '',
            $alumni->posisi ?? '',
            $alumni->sertifikats->pluck('nama')->join(' '),
            $alumni->sertifikats->pluck('jenis')->join(' '),
        ]))));

        $matchedDemand = [];
        $missingDemand = [];
        foreach ($topDemand as $kw) {
            if (str_contains($cvCorpus, $kw)) {
                $matchedDemand[] = $kw;
            } else {
                $missingDemand[] = $kw;
            }
        }

        $score = 10; // Baseline akun & profil dasar
        $tips = [];

        if ($alumni->jurusan_id && $alumni->tahun_lulus) {
            $score += 10;
        }
        if (trim((string) $alumni->kabupaten_kota) !== '' || trim((string) $alumni->alamat) !== '') {
            $score += 10;
        } else {
            $tips[] = 'Lengkapi Kota/Kabupaten domisili agar loker area sekitar mendapat prioritas kecocokan.';
        }

        $skillsList = is_array($alumni->keahlian)
            ? array_values(array_filter(array_map('trim', $alumni->keahlian)))
            : array_values(array_filter(array_map('trim', explode(',', $alumni->keahlian_text))));
        if (count($skillsList) >= 3) {
            $score += 25;
        } elseif (count($skillsList) > 0) {
            $score += 15;
            $tips[] = 'Tambahkan minimal 3 keahlian teknis spesifik (saat ini baru ' . count($skillsList) . ').';
        } else {
            $tips[] = 'Isi kolom Keahlian di Profil agar sistem dapat mencocokkan CV Anda dengan lowongan.';
        }

        $hasExp = ! empty($alumni->pengalaman) || trim((string) $alumni->pekerjaan) !== '';
        if ($hasExp) {
            $score += 15;
        } else {
            $tips[] = 'Catat pengalaman PKL, praktik bengkel/lab, proyek sekolah, atau organisasi di Profil.';
        }

        $certCount = $alumni->sertifikats->count();
        if ($certCount > 0) {
            $score += min(15, $certCount * 8);
        } else {
            $tips[] = 'Unggah sertifikat uji kompetensi, pelatihan, atau PKL untuk menambah nilai jual ke HRD.';
        }

        if (! empty($topDemand)) {
            $demandRatio = count($matchedDemand) / count($topDemand);
            $score += (int) round($demandRatio * 15);
        } else {
            $score += 10;
        }

        $score = min(100, $score);
        $level = $score >= 80 ? 'Siap Bersaing' : ($score >= 55 ? 'Cukup Baik' : 'Perlu Dilengkapi');

        return [
            'score' => $score,
            'level' => $level,
            'top_keywords' => $topDemand,
            'matched_keywords' => $matchedDemand,
            'missing_keywords' => array_slice($missingDemand, 0, 5),
            'tips' => $tips,
        ];
    }

    private function normalizePersonName(string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', Str::lower(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $name))));
    }

    public function extractKeywords(string $text): array
    {
        if (trim($text) === '') {
            return [];
        }

        $normalized = Str::lower(preg_replace('/[^\p{L}\p{N}\+\#]+/u', ' ', $text));
        $tokens = preg_split('/\s+/', trim($normalized)) ?: [];

        $keywords = [];
        foreach ($tokens as $tok) {
            if (mb_strlen($tok) < 2 || in_array($tok, self::STOPWORDS, true) || is_numeric($tok)) {
                continue;
            }
            $keywords[$tok] = $tok;
            if (count($keywords) >= 20) {
                break;
            }
        }

        return array_values($keywords);
    }

    private function scoreCandidate(
        Alumni $alumni,
        array $keywords,
        array $typedKeywords,
        ?int $targetJurusanId,
        string $targetCity,
        bool $forJobCard = false
    ): array {
        $score = 0;
        $maxPossible = 25; // Baseline: kesiapan kerja (15) + sertifikat (10)
        $reasons = [];

        $jurusanText = Str::lower(trim(($alumni->jurusan?->nama ?? '') . ' ' . ($alumni->jurusan?->kode ?? '')));
        $skillsText = Str::lower(trim(
            $alumni->keahlian_text . ' '
            . implode(' ', (array) ($alumni->pengalaman ?? [])) . ' '
            . ($alumni->pekerjaan ?? '') . ' '
            . ($alumni->posisi ?? '') . ' '
            . ($alumni->nama_perusahaan ?? '')
        ));
        $certText = Str::lower(trim(
            $alumni->sertifikats->pluck('nama')->join(' ') . ' '
            . $alumni->sertifikats->pluck('jenis')->join(' ') . ' '
            . $alumni->sertifikats->pluck('penerbit')->join(' ')
        ));
        $locationText = Str::lower(trim(($alumni->kabupaten_kota ?? '') . ' ' . ($alumni->provinsi ?? '') . ' ' . ($alumni->alamat ?? '')));
        $nameText = Str::lower((string) ($alumni->user?->name ?? ''));
        $fullCorpus = trim("{$jurusanText} {$skillsText} {$certText} {$locationText} {$nameText}");

        // 1. Target Jurusan (30 pts)
        if ($targetJurusanId) {
            $maxPossible += 30;
            if ((int) $alumni->jurusan_id === $targetJurusanId) {
                $score += 30;
                $reasons[] = 'Jurusan cocok (' . ($alumni->jurusan?->kode ?? '-') . ')';
            }
        }

        // 2. Kata Kunci Kualifikasi (45 pts)
        $matchedKeywords = [];
        $matchedTyped = [];
        $nameMatched = false;

        if (! empty($keywords)) {
            $maxPossible += 45;
            foreach ($keywords as $kw) {
                if (str_contains($fullCorpus, $kw)) {
                    $matchedKeywords[] = $kw;
                }
            }
            $ratio = count($matchedKeywords) / count($keywords);
            $score += (int) round($ratio * 45);
        }

        if (! empty($typedKeywords)) {
            foreach ($typedKeywords as $tk) {
                if (str_contains($nameText, $tk)) {
                    $nameMatched = true;
                }
                if (str_contains($fullCorpus, $tk)) {
                    $matchedTyped[] = $tk;
                }
            }
        }

        if (! empty($matchedKeywords)) {
            $reasons[] = 'Kata kunci: ' . implode(', ', array_slice($matchedKeywords, 0, 5));
        }

        // 3. Lokasi / Kota (jika spesifik dari lowongan/kriteria dan tidak ikut kata kunci atau sebagai bonus)
        if ($targetCity !== '') {
            $cityLower = Str::lower($targetCity);
            if ($locationText !== '' && (str_contains($locationText, $cityLower) || str_contains($cityLower, Str::lower((string) $alumni->kabupaten_kota)))) {
                $maxPossible += 10;
                $score += 10;
                $reasons[] = 'Domisili sesuai (' . ($alumni->kabupaten_kota ?: $targetCity) . ')';
            }
        }

        // 4. Sertifikat Kompetensi (10 pts)
        $certCount = $alumni->sertifikats->count();
        if ($certCount > 0) {
            $score += 10;
            $reasons[] = "{$certCount} sertifikat";
        }

        // 5. Status Kesiapan Kerja & Kelengkapan CV (15 pts)
        if ($alumni->status === 'belum_bekerja') {
            $score += 10;
            if (! $forJobCard) {
                $reasons[] = 'Belum Bekerja (Siap Rekrut)';
            }
        } elseif ($alumni->is_siswa_kelas_12) {
            $score += 8;
            if (! $forJobCard) {
                $reasons[] = 'Siswa Kelas 12';
            }
        } elseif ($alumni->status === 'lainnya') {
            $score += 5;
        }

        if ($skillsText !== '') {
            $score += 5;
        }

        $percent = $maxPossible > 0 ? min(100, (int) round(($score / $maxPossible) * 100)) : 0;

        return [
            'score' => $percent,
            'reasons' => $reasons,
            'matched_keywords' => $matchedKeywords,
            'matched_typed' => $matchedTyped,
            'name_matched' => $nameMatched,
        ];
    }
}
