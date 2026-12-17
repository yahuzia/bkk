<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = ['nama', 'email', 'telepon', 'subjek', 'pesan', 'status'];

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'dibaca' => 'Dibaca',
            'selesai' => 'Selesai',
            default => 'Baru',
        };
    }
}
