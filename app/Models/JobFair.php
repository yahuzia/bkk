<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JobFair extends Model
{
    protected $fillable = [
        'nama',
        'deskripsi',
        'panitia',
        'lokasi',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'terbuka_untuk_umum',
        'target_angkatan_mode',
        'target_tahun_lulus',
        'izinkan_kelas_12',
        'gate_token',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal_mulai' => 'datetime',
        'tanggal_selesai' => 'datetime',
        'terbuka_untuk_umum' => 'boolean',
        'target_tahun_lulus' => 'array',
        'izinkan_kelas_12' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $event) {
            if (empty($event->gate_token)) {
                $event->gate_token = self::generateGateToken();
            }
        });
    }

    public static function generateGateToken(): string
    {
        do {
            $token = 'GATE-'.strtoupper(Str::random(8));
        } while (self::where('gate_token', $token)->exists());

        return $token;
    }

    public function ensureGateToken(): string
    {
        if (empty($this->gate_token)) {
            $this->gate_token = self::generateGateToken();
            $this->save();
        }

        return $this->gate_token;
    }

    public function getGatePublicUrlAttribute(): string
    {
        return route('jobfair.gate.form', $this->gate_token ?: $this->ensureGateToken());
    }

    public function participants() { return $this->hasMany(JobFairParticipant::class); }
    public function companies() { return $this->hasMany(JobFairCompany::class); }
    public function applications() { return $this->hasMany(JobFairApplication::class); }
    public function creator() { return $this->belongsTo(User::class,'dibuat_oleh'); }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status){'draft'=>'Draft','dibuka'=>'Dibuka','ditutup'=>'Ditutup','selesai'=>'Selesai',default=>$this->status};
    }

    public function getTargetPesertaLabelAttribute(): string
    {
        return $this->terbuka_untuk_umum ? 'Terbuka untuk Umum & Alumni' : 'Khusus Alumni & Siswa';
    }

    public function getTargetAngkatanLabelAttribute(): string
    {
        $mode = $this->target_angkatan_mode ?: 'semua';
        if ($mode === 'lulusan_baru') {
            $curr = (int) now()->year;

            return 'Khusus Kelas 12 & Lulusan Baru (' . ($curr - 1) . '–' . $curr . ')';
        }

        if ($mode === 'tertentu') {
            $years = array_values(array_unique(array_filter(array_map('intval', (array) ($this->target_tahun_lulus ?? [])))));
            sort($years);
            $text = ! empty($years) ? 'Khusus Angkatan ' . implode(', ', $years) : 'Angkatan Tertentu';
            if ($this->izinkan_kelas_12) {
                $text .= ! empty($years) ? ' + Siswa Kelas 12' : 'Khusus Siswa Kelas 12';
            }

            return $text;
        }

        return 'Semua Angkatan';
    }

    public function isRestrictedToSpecificCohort(): bool
    {
        return in_array($this->target_angkatan_mode ?: 'semua', ['lulusan_baru', 'tertentu'], true);
    }

    public function isEligibleForAlumni(?Alumni $alumni): bool
    {
        $mode = $this->target_angkatan_mode ?: 'semua';
        if ($mode === 'semua') {
            return true;
        }

        if (! $alumni) {
            return false;
        }

        $includeKelas12 = $mode === 'lulusan_baru' || ($mode === 'tertentu' && (bool) $this->izinkan_kelas_12);
        if ($alumni->is_siswa_kelas_12 && $includeKelas12) {
            return true;
        }

        $tahun = (int) ($alumni->tahun_lulus ?? 0);
        if ($tahun <= 0) {
            return false;
        }

        if ($mode === 'lulusan_baru') {
            return $tahun >= ((int) now()->year - 1);
        }

        if ($mode === 'tertentu') {
            $years = array_map('intval', (array) ($this->target_tahun_lulus ?? []));

            return in_array($tahun, $years, true);
        }

        return true;
    }

    public function isVisibleToViewer(?User $user): bool
    {
        if ($user && $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah', 'guru_kaprog', 'perusahaan'])) {
            return true;
        }

        if ($user && $user->hasRole('alumni')) {
            return $this->isEligibleForAlumni($user->alumni);
        }

        // Pengunjung non-login hanya melihat event semua angkatan atau yang memang dibuka untuk umum
        return ! $this->isRestrictedToSpecificCohort() || (bool) $this->terbuka_untuk_umum;
    }

    public function getIneligibleReasonForAlumni(): string
    {
        return "Mohon maaf, agenda \"{$this->nama}\" hanya diperuntukkan bagi {$this->target_angkatan_label}.";
    }
}
