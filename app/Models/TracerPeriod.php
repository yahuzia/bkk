<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TracerPeriod extends Model
{
    protected $fillable = ['nama','tahun_lulus_target','mulai','selesai','is_active','deskripsi'];
    protected $casts = ['is_active'=>'boolean','mulai'=>'date','selesai'=>'date'];

    public function questions() { return $this->hasMany(TracerQuestion::class)->orderBy('urutan'); }
    public function invitations() { return $this->hasMany(TracerInvitation::class); }
    public function responses() { return $this->hasManyThrough(TracerResponse::class, TracerInvitation::class); }

    public function getResponseRateAttribute(): array
    {
        $total = $this->invitations()->count();
        $filled = $this->invitations()->whereNotNull('filled_at')->count();
        return ['total'=>$total,'filled'=>$filled,'percent'=>$total?round($filled/$total*100):0];
    }
}
