<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TracerInvitation extends Model
{
    protected $fillable = ['tracer_period_id','alumni_id','token','sent_at','filled_at'];
    protected $casts = ['sent_at'=>'datetime','filled_at'=>'datetime'];

    public function period() { return $this->belongsTo(TracerPeriod::class,'tracer_period_id'); }
    public function alumni() { return $this->belongsTo(Alumni::class); }
    public function responses() { return $this->hasMany(TracerResponse::class); }

    public static function generateToken(): string
    {
        do { $token = Str::random(48); } while (static::where('token',$token)->exists());
        return $token;
    }

    public function getUrlAttribute(): string
    {
        return url('/tracer/'.$this->token);
    }
}
