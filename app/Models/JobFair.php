<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class JobFair extends Model
{
    protected $fillable = ['nama','deskripsi','panitia','lokasi','tanggal_mulai','tanggal_selesai','status','terbuka_untuk_umum','gate_token','dibuat_oleh'];
    protected $casts = ['tanggal_mulai'=>'datetime','tanggal_selesai'=>'datetime','terbuka_untuk_umum'=>'boolean'];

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
}
