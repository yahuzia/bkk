<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JobFairCompany extends Model
{
    protected $fillable = [
        'job_fair_id',
        'perusahaan_id',
        'lowongan_id',
        'posisi_dibuka',
        'kebutuhan_stan',
        'booth_kode',
        'qr_token',
        'butuh_ruang_interview',
        'ruang_interview',
        'status',
    ];

    protected $casts = [
        'butuh_ruang_interview' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $company) {
            if (empty($company->qr_token)) {
                $company->qr_token = self::generateQrToken();
            }
        });
    }

    public static function generateQrToken(): string
    {
        do {
            $token = 'STAN-'.strtoupper(Str::random(8));
        } while (self::where('qr_token', $token)->exists());

        return $token;
    }

    public function ensureQrToken(): string
    {
        if (empty($this->qr_token)) {
            $this->qr_token = self::generateQrToken();
            $this->save();
        }

        return $this->qr_token;
    }

    public function jobFair() { return $this->belongsTo(JobFair::class); }
    public function perusahaan() { return $this->belongsTo(Perusahaan::class); }
    public function lowongan() { return $this->belongsTo(Lowongan::class); }
    public function applications() { return $this->hasMany(JobFairApplication::class, 'job_fair_company_id'); }
}
