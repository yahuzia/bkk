<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlumniContactLog extends Model
{
    protected $fillable = ['alumni_id', 'user_id', 'metode', 'hasil', 'catatan'];

    public function alumni() { return $this->belongsTo(Alumni::class); }
    public function staff() { return $this->belongsTo(User::class, 'user_id'); }
}
