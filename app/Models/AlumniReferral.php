<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AlumniReferral extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'alumni_id',
        'jurusan_id',
        'jenis',
        'nama_instansi',
        'bidang_usaha',
        'kota',
        'alamat_instansi',
        'posisi',
        'kuota',
        'jabatan_alumni',
        'kontak_hrd_nama',
        'kontak_hrd_jabatan',
        'kontak_hrd_telepon',
        'kontak_hrd_email',
        'deskripsi',
        'batas_tanggal',
        'bersedia_penghubung',
        'lampiran_path',
        'status',
        'catatan_bkk',
        'diproses_oleh',
        'diproses_pada',
        'perusahaan_id',
        'lowongan_id',
    ];

    protected $casts = [
        'batas_tanggal' => 'date',
        'bersedia_penghubung' => 'boolean',
        'diproses_pada' => 'datetime',
        'kuota' => 'integer',
    ];

    public function alumni()
    {
        return $this->belongsTo(Alumni::class);
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function perusahaan()
    {
        return $this->belongsTo(Perusahaan::class);
    }

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis) {
            'pkl' => 'Peluang PKL / Magang',
            'kerja_dan_pkl' => 'Lowongan Kerja & PKL',
            default => 'Lowongan Kerja',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'diproses' => 'Dihubungi BKK',
            'disetujui_tayang' => 'Tayang sebagai Lowongan',
            'diteruskan_pkl' => 'Diteruskan ke Tim PKL',
            'ditutup' => 'Ditutup / Selesai',
            'ditolak' => 'Ditolak',
            default => 'Menunggu Verifikasi BKK',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'diproses' => 'badge-blue',
            'disetujui_tayang' => 'badge-green',
            'diteruskan_pkl' => 'badge-indigo',
            'ditolak' => 'badge-red',
            'ditutup' => 'badge-slate',
            default => 'badge-amber',
        };
    }
}
