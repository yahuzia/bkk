<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'judul', 'slug', 'kategori', 'ringkasan', 'konten',
        'gambar_path', 'tanggal_acara', 'is_published', 'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal_acara' => 'date',
        'is_published' => 'boolean',
    ];

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function getKategoriLabelAttribute(): string
    {
        return match ($this->kategori) {
            'pengumuman' => 'Pengumuman',
            'agenda' => 'Agenda',
            default => 'Berita',
        };
    }
}
