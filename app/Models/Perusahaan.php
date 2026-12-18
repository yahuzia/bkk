<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Perusahaan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'nama_perusahaan', 'logo_path', 'jenis_mitra', 'nib', 'nomor_izin_lpk', 'bidang_usaha',
        'negara_tujuan', 'alamat', 'kota', 'provinsi', 'website', 'nama_pic', 'jabatan_pic',
        'no_pic', 'email_pic', 'deskripsi', 'status_verifikasi', 'diverifikasi_pada', 'catatan_verifikasi',
        'mou_nomor', 'mou_mulai', 'mou_berakhir', 'mou_file_path',
        'mou_pkl_nomor', 'mou_pkl_mulai', 'mou_pkl_berakhir', 'mou_pkl_file_path',
        'mou_lpk_nomor', 'mou_lpk_mulai', 'mou_lpk_berakhir', 'mou_lpk_file_path',
        'mou_catatan',
    ];

    protected $casts = [
        'diverifikasi_pada' => 'datetime',
        'mou_mulai' => 'date',
        'mou_berakhir' => 'date',
        'mou_pkl_mulai' => 'date',
        'mou_pkl_berakhir' => 'date',
        'mou_lpk_mulai' => 'date',
        'mou_lpk_berakhir' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lowongans()
    {
        return $this->hasMany(Lowongan::class);
    }

    public function pkls()
    {
        return $this->hasMany(Pkl::class);
    }

    public function members()
    {
        return $this->hasMany(PerusahaanMember::class);
    }

    public function getIsLpkAttribute(): bool
    {
        return $this->jenis_mitra === 'lpk';
    }

    public function getJenisMitraLabelAttribute(): string
    {
        return $this->jenis_mitra === 'lpk'
            ? 'LPK / Penyaluran Luar Negeri'
            : 'Perusahaan Industri';
    }

    public function getIsMouExpiringAttribute(): bool
    {
        return $this->mou_berakhir && $this->mou_berakhir->isBetween(now(), now()->addDays(60));
    }

    public function getIsMouPklExpiringAttribute(): bool
    {
        return $this->mou_pkl_berakhir && $this->mou_pkl_berakhir->isBetween(now(), now()->addDays(60));
    }

    public function mouStatusInfo(string $type = 'bkk'): array
    {
        $nomor = match ($type) {
            'pkl' => $this->mou_pkl_nomor,
            'lpk' => $this->mou_lpk_nomor,
            default => $this->mou_nomor,
        };
        $mulai = match ($type) {
            'pkl' => $this->mou_pkl_mulai,
            'lpk' => $this->mou_lpk_mulai,
            default => $this->mou_mulai,
        };
        $berakhir = match ($type) {
            'pkl' => $this->mou_pkl_berakhir,
            'lpk' => $this->mou_lpk_berakhir,
            default => $this->mou_berakhir,
        };
        $filePath = match ($type) {
            'pkl' => $this->mou_pkl_file_path,
            'lpk' => $this->mou_lpk_file_path,
            default => $this->mou_file_path,
        };

        if (! $nomor && ! $berakhir && ! $filePath) {
            return ['status' => 'none', 'label' => 'Belum ada', 'badge' => 'badge-slate', 'nomor' => null, 'mulai' => null, 'berakhir' => null, 'file_path' => null];
        }
        if ($berakhir && $berakhir->isPast() && ! $berakhir->isToday()) {
            return ['status' => 'expired', 'label' => 'Kadaluarsa', 'badge' => 'badge-red', 'nomor' => $nomor, 'mulai' => $mulai, 'berakhir' => $berakhir, 'file_path' => $filePath];
        }
        if ($berakhir && $berakhir->lte(now()->addDays(60))) {
            return ['status' => 'expiring', 'label' => 'Segera Berakhir', 'badge' => 'badge-amber', 'nomor' => $nomor, 'mulai' => $mulai, 'berakhir' => $berakhir, 'file_path' => $filePath];
        }

        return ['status' => 'active', 'label' => 'Aktif', 'badge' => 'badge-green', 'nomor' => $nomor, 'mulai' => $mulai, 'berakhir' => $berakhir, 'file_path' => $filePath];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_verifikasi) {
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => 'Menunggu verifikasi',
        };
    }
}
