<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lamaran extends Model
{
    use HasFactory;

    protected $fillable = [
        'lowongan_id', 'alumni_id', 'status', 'catatan', 'dijadwalkan_wawancara',
        'cv_snapshot', 'diproses_oleh', 'skor_wawancara', 'rekomendasi_hasil',
    ];
    protected $casts = [
        'dijadwalkan_wawancara' => 'datetime',
        'cv_snapshot' => 'array',
        'skor_wawancara' => 'decimal:2',
    ];

    public function lowongan() { return $this->belongsTo(Lowongan::class); }
    public function alumni() { return $this->belongsTo(Alumni::class); }
    public function processor() { return $this->belongsTo(User::class, 'diproses_oleh'); }
    public function documents() { return $this->hasMany(LamaranDocument::class); }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'dikirim' => 'Dikirim', 'seleksi_berkas' => 'Seleksi Berkas', 'tes' => 'Tes',
            'wawancara' => 'Wawancara', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak', default => $this->status,
        };
    }

    public function getJadwalLabelAttribute(): string
    {
        return match($this->status) {
            'tes' => 'Jadwal Tes',
            'wawancara' => 'Jadwal Wawancara',
            'seleksi_berkas' => 'Jadwal Seleksi',
            default => 'Jadwal',
        };
    }
}
