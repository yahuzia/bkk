<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LowonganRecommendation extends Model
{
    protected $fillable = ['lowongan_id', 'alumni_id', 'rekomendasi_oleh', 'catatan'];

    public function lowongan() { return $this->belongsTo(Lowongan::class); }
    public function alumni() { return $this->belongsTo(Alumni::class); }
    public function staff() { return $this->belongsTo(User::class, 'rekomendasi_oleh'); }
}
