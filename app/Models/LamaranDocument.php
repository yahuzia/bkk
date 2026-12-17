<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LamaranDocument extends Model
{
    protected $fillable = [
        'lamaran_id',
        'requested_by',
        'nama_berkas',
        'instruksi',
        'batas_waktu',
        'status',
        'file_path',
        'file_asli',
        'catatan_perekrut',
        'uploaded_at',
        'reviewed_at',
    ];

    protected $casts = [
        'batas_waktu' => 'date',
        'uploaded_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function lamaran()
    {
        return $this->belongsTo(Lamaran::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'diunggah' => 'Menunggu Tinjauan',
            'revisi' => 'Perlu Revisi',
            'disetujui' => 'Disetujui',
            default => 'Menunggu Unggah',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'disetujui' => 'badge-green',
            'revisi' => 'badge-red',
            'diunggah' => 'badge-blue',
            default => 'badge-amber',
        };
    }
}
