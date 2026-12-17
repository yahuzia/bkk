<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployerEvaluation extends Model
{
    protected $fillable = [
        'perusahaan_id',
        'alumni_id',
        'jurusan_id',
        'nama_lulusan',
        'tahun_lulus',
        'sikap_kerja',
        'kompetensi_teknis',
        'komunikasi',
        'disiplin',
        'kepuasan_umum',
        'kesesuaian_kurikulum',
        'rekrut_lagi',
        'saran_kurikulum',
    ];

    protected $casts = [
        'rekrut_lagi' => 'boolean',
    ];

    public function perusahaan()
    {
        return $this->belongsTo(Perusahaan::class);
    }

    public function alumni()
    {
        return $this->belongsTo(Alumni::class);
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function getRataRataSkorAttribute(): float
    {
        return round(($this->sikap_kerja + $this->kompetensi_teknis + $this->komunikasi + $this->disiplin + $this->kepuasan_umum) / 5, 2);
    }
}
