<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViolationEvent extends Model
{
    protected $fillable = [
        'user_id', 'ujian_id', 'hasil_id', 'event_id', 'page_session_id',
        'trigger', 'event_type', 'visibility_state', 'client_ts',
        'hidden_duration_ms', 'internal_navigation', 'has_user_interacted',
        'trace_payload', 'received_at', 'counted', 'decision_reason',
        'user_agent', 'url',
    ];

    protected $casts = [
        'counted' => 'boolean',
        'internal_navigation' => 'boolean',
        'has_user_interacted' => 'boolean',
        'received_at' => 'datetime',
        'trace_payload' => 'array',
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
