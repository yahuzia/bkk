<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lowongan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'perusahaan_id', 'dibuat_oleh', 'judul', 'deskripsi', 'kualifikasi', 'jurusan_id', 'tipe',
        'lokasi', 'is_luar_negeri', 'negara_tujuan', 'program_lpk', 'durasi_pelatihan', 'skema_biaya',
        'gaji_min', 'gaji_max', 'batas_lamaran', 'status', 'sumber', 'is_job_fair_bridge', 'brosur_path',
    ];

    protected $casts = [
        'is_luar_negeri' => 'boolean',
        'is_job_fair_bridge' => 'boolean',
        'batas_lamaran' => 'date',
        'gaji_min' => 'decimal:0',
        'gaji_max' => 'decimal:0',
    ];

    public function perusahaan() { return $this->belongsTo(Perusahaan::class); }
    public function jurusan() { return $this->belongsTo(Jurusan::class); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function lamarans() { return $this->hasMany(Lamaran::class); }
    public function recommendations() { return $this->hasMany(LowonganRecommendation::class); }

    public function getTipeLabelAttribute(): string
    {
        return match($this->tipe) {
            'fulltime' => 'Penuh Waktu', 'parttime' => 'Paruh Waktu', 'magang' => 'Magang', 'kontrak' => 'Kontrak', default => $this->tipe,
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'aktif' => 'Aktif', 'draft' => 'Draft', 'ditutup' => 'Ditutup', default => $this->status,
        };
    }

    public function scopeAktif($q)
    {
        return $q->where('status', 'aktif')
            ->where('is_job_fair_bridge', false)
            ->where(function ($w) {
                $w->whereNull('batas_lamaran')->orWhere('batas_lamaran', '>=', now()->toDateString());
            });
    }
}
