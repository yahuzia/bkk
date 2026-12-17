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
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
        'notified_ready_at' => 'datetime',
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
