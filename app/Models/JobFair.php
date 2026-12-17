<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobFair extends Model
{
    protected $fillable = ['nama','deskripsi','panitia','lokasi','tanggal_mulai','tanggal_selesai','status','terbuka_untuk_umum','dibuat_oleh'];
    protected $casts = ['tanggal_mulai'=>'datetime','tanggal_selesai'=>'datetime','terbuka_untuk_umum'=>'boolean'];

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
