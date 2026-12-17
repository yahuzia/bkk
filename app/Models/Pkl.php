<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pkl extends Model
{
    protected $fillable = ['nama_siswa','nis','kelas','jurusan_id','perusahaan_id','nama_perusahaan','pembimbing_sekolah','pembimbing_industri','tanggal_mulai','tanggal_selesai','status','catatan'];
    protected $casts = ['tanggal_mulai'=>'date','tanggal_selesai'=>'date'];

    public function jurusan(){ return $this->belongsTo(Jurusan::class); }
    public function perusahaan(){ return $this->belongsTo(Perusahaan::class); }
}
