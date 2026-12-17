<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TracerQuestion extends Model
{
    protected $fillable = ['tracer_period_id','bagian','pertanyaan','tipe','opsi','untuk_status','is_status_question','wajib','urutan'];
    protected $casts = ['opsi'=>'array','wajib'=>'boolean','is_status_question'=>'boolean'];

    public function period() { return $this->belongsTo(TracerPeriod::class,'tracer_period_id'); }
    public function responses() { return $this->hasMany(TracerResponse::class); }
}
