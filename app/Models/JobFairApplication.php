<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobFairApplication extends Model
{
    protected $fillable = [
        'job_fair_id',
        'job_fair_company_id',
        'alumni_id',
        'job_fair_participant_id',
        'lamaran_id',
        'posisi_dilamar',
        'catatan',
        'status',
        'nomor_antrean',
        'scanned_at',
        'notified_ready_at',
        'skor_komunikasi',
        'skor_teknis',
        'skor_sikap',
        'skor_rata_rata',
        'rekomendasi_hasil',
        'dinilai_oleh',
        'dinilai_pada',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
        'notified_ready_at' => 'datetime',
        'dinilai_pada' => 'datetime',
        'skor_rata_rata' => 'decimal:2',
    ];

    public function jobFair()
    {
        return $this->belongsTo(JobFair::class);
    }

    public function company()
    {
        return $this->belongsTo(JobFairCompany::class, 'job_fair_company_id');
    }

    public function alumni()
    {
        return $this->belongsTo(Alumni::class);
    }

    public function participant()
    {
        return $this->belongsTo(JobFairParticipant::class, 'job_fair_participant_id');
    }

    public function lamaran()
    {
        return $this->belongsTo(Lamaran::class);
    }

    public function interviewer()
    {
        return $this->belongsTo(User::class, 'dinilai_oleh');
    }

    public function getRekomendasiLabelAttribute(): string
    {
        return match ($this->rekomendasi_hasil) {
            'direkomendasikan' => 'Lolos / Direkomendasikan',
            'cadangan' => 'Cadangan',
            'tidak_cocok' => 'Tidak Cocok',
            default => 'Belum Dinilai',
        };
    }

    public function getRekomendasiBadgeClassAttribute(): string
    {
        return match ($this->rekomendasi_hasil) {
            'direkomendasikan' => 'badge-green',
            'cadangan' => 'badge-amber',
            'tidak_cocok' => 'badge-red',
            default => 'badge-slate',
        };
    }

    public function getIsUmumAttribute(): bool
    {
        return $this->alumni_id === null && ($this->participant?->is_umum ?? true);
    }

    public function getKategoriLabelAttribute(): string
    {
        return $this->is_umum ? 'Umum' : 'Alumni/Siswa';
    }

    public function getNamaPelamarAttribute(): string
    {
        return $this->alumni?->user?->name ?? $this->participant?->nama_peserta ?? '-';
    }

    public function getSubJudulPelamarAttribute(): string
    {
        if ($this->alumni) {
            return trim(($this->alumni->jurusan?->nama ?? '-').' ('.($this->alumni->tahun_lulus ?? '-').')');
        }

        return $this->participant?->latar_label ?? 'Peserta Umum';
    }

    public function getEmailPelamarAttribute(): ?string
    {
        return $this->alumni?->user?->email ?? $this->participant?->umum_email;
    }

    public function getPhonePelamarAttribute(): ?string
    {
        return $this->alumni?->user?->phone ?? $this->participant?->umum_phone;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'antre_interview' => 'Antre Interview',
            'sedang_interview' => 'Sedang Interview',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            default => 'Menunggu',
        };
    }
}
