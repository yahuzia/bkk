<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TracerResponse extends Model
{
    protected $fillable = ['tracer_invitation_id','tracer_question_id','jawaban'];
    public function invitation() { return $this->belongsTo(TracerInvitation::class,'tracer_invitation_id'); }
    public function question() { return $this->belongsTo(TracerQuestion::class,'tracer_question_id'); }
}
