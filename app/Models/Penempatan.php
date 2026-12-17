<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Penempatan extends Model
{
    use HasFactory;

    protected $fillable = ['alumni_id','perusahaan_id','lowongan_id','nama_perusahaan','posisi','tanggal_mulai','sumber','catatan'];
    protected $casts = ['tanggal_mulai' => 'date'];

    public function alumni() { return $this->belongsTo(Alumni::class); }
    public function perusahaan() { return $this->belongsTo(Perusahaan::class); }
    public function lowongan() { return $this->belongsTo(Lowongan::class); }
}
