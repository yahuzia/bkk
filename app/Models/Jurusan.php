<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jurusan extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'tahun_berdiri',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the alumni for the jurusan.
     */
    public function alumni()
    {
        return $this->hasMany(Alumni::class);
    }

    public function lowongans()
    {
        return $this->hasMany(Lowongan::class);
    }

    public function pkls()
    {
        return $this->hasMany(Pkl::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Scope active jurusan.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
