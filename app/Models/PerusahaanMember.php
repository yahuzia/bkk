<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerusahaanMember extends Model
{
    protected $fillable = ['perusahaan_id', 'user_id', 'peran'];

    public function perusahaan() { return $this->belongsTo(Perusahaan::class); }
    public function user() { return $this->belongsTo(User::class); }
}
