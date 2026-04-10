<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViolationEvent extends Model
{
    protected $fillable = [
        'user_id', 'ujian_id', 'hasil_id', 'event_id', 'page_session_id',
        'trigger', 'visibility_state', 'client_ts', 'received_at',
        'counted', 'decision_reason', 'user_agent', 'url',
    ];

    protected $casts = [
        'counted' => 'boolean',
        'received_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ujian()
    {
        return $this->belongsTo(Ujian::class);
    }

    public function hasil()
    {
        return $this->belongsTo(Hasil::class);
    }
}
