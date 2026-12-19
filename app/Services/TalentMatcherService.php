<?php

namespace App\Services;

use App\Models\Alumni;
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

        $matchCriteria = $this->buildLowonganMatchCriteria($lowongan, $rawQuery, $explicitJurusanId, $explicitCity);
        $keywords = $matchCriteria['keywords'];
        $typedKeywords = $matchCriteria['typed_keywords'];
        $targetJurusanId = $matchCriteria['jurusan_id'];
        $targetCity = $matchCriteria['city'];

        $query = Alumni::with([
            'user:id,name,email,phone,is_active',
            'jurusan:id,kode,nama',
            'sertifikats:id,alumni_id,nama,jenis,penerbit',
        ])->whereHas('user', fn ($u) => $u->where('is_active', true));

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
            $results->push($alumni);
        }

        return $results->sort(function (Alumni $a, Alumni $b) {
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
