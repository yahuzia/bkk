<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LowonganReport extends Model
{
    protected $fillable = [
        'lowongan_id', 'user_id', 'pelapor_nama', 'pelapor_kontak',
        'alasan', 'status', 'catatan_admin',
    ];

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class);
    }

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'ditinjau' => 'Ditinjau',
            'selesai' => 'Selesai',
            default => 'Baru',
        };
    }
}
