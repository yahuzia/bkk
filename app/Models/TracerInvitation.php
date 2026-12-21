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
        do {
            $token = Str::random(48);
        } while (static::where('token', $token)->exists());

        return $token;
    }

    /**
     * Ensure an alumni has invitations for all active TracerPeriods matching their graduation year.
     */
    public static function syncActiveForAlumni(?Alumni $alumni): void
    {
        if (! $alumni || $alumni->is_siswa_kelas_12) {
            return;
        }

        $existingPeriodIds = static::where('alumni_id', $alumni->id)
            ->pluck('tracer_period_id')
            ->all();

        $missingPeriods = TracerPeriod::where('is_active', true)
            ->when(! empty($existingPeriodIds), fn ($q) => $q->whereNotIn('id', $existingPeriodIds))
            ->where(function ($q) use ($alumni) {
                $q->whereNull('tahun_lulus_target');
                if ($alumni->tahun_lulus) {
                    $q->orWhere('tahun_lulus_target', $alumni->tahun_lulus);
                }
            })
            ->get(['id']);

        if ($missingPeriods->isEmpty()) {
            return;
        }

        $now = now();
        $rows = [];
        foreach ($missingPeriods as $period) {
            $rows[] = [
                'tracer_period_id' => $period->id,
                'alumni_id' => $alumni->id,
                'token' => static::generateToken(),
                'sent_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        static::insertOrIgnore($rows);
    }

    public function getUrlAttribute(): string
    {
        return url('/tracer/'.$this->token);
    }
}
