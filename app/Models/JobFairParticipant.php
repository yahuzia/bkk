<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JobFairParticipant extends Model
{
    protected $fillable = [
        'job_fair_id',
        'alumni_id',
        'tipe_peserta',
        'umum_nama',
        'umum_nik',
        'umum_email',
        'umum_phone',
        'umum_pendidikan',
        'umum_asal_sekolah',
        'umum_keahlian',
        'umum_cv_path',
        'token',
        'status',
        'registered_at',
        'checked_in_at',
        'checked_in_by',
        'catatan',
    ];

    protected $casts = [
        'registered_at' => 'datetime',
        'checked_in_at' => 'datetime',
    ];

    public function jobFair()
    {
        return $this->belongsTo(JobFair::class);
    }

    public function alumni()
    {
        return $this->belongsTo(Alumni::class);
    }

    public function checkedInBy()
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function applications()
    {
        return $this->hasMany(JobFairApplication::class, 'job_fair_participant_id');
    }

    public function getIsUmumAttribute(): bool
    {
        return $this->tipe_peserta === 'umum' || $this->alumni_id === null;
    }

    public function getKategoriLabelAttribute(): string
    {
        return $this->is_umum ? 'Umum' : 'Alumni/Siswa';
    }

    public function getNamaPesertaAttribute(): string
    {
        return $this->is_umum
            ? ($this->umum_nama ?: 'Peserta Umum')
            : ($this->alumni?->user?->name ?? '-');
    }

    public function getEmailPesertaAttribute(): ?string
    {
        return $this->is_umum ? $this->umum_email : $this->alumni?->user?->email;
    }

    public function getPhonePesertaAttribute(): ?string
    {
        return $this->is_umum ? $this->umum_phone : $this->alumni?->user?->phone;
    }

    public function getIdentitasUtamaAttribute(): string
    {
        return $this->is_umum
            ? ($this->umum_nik ?: '-')
            : ($this->alumni?->nisn ?: '-');
    }

    public function getLatarLabelAttribute(): string
    {
        if ($this->is_umum) {
            return trim(($this->umum_pendidikan ?: 'Umum').($this->umum_asal_sekolah ? ' · '.$this->umum_asal_sekolah : ''));
        }

        return trim(($this->alumni?->jurusan?->nama ?: '-').' / '.($this->alumni?->tahun_lulus ?: '-'));
    }

    public static function generateToken(): string
    {
        do {
            $token = Str::upper(Str::random(12));
        } while (static::where('token', $token)->exists());

        return $token;
    }

    public function getCheckinUrlAttribute(): string
    {
        return url('/admin/jobfair/checkin/'.$this->token);
    }
}
