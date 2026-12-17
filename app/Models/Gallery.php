<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gallery extends Model
{
    protected $fillable = ['judul', 'kegiatan', 'deskripsi', 'gambar_path', 'tanggal', 'dibuat_oleh'];

    protected $casts = ['tanggal' => 'date'];

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
