<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    protected $fillable = [
        'security_event_id',
        'assigned_user_id',
        'title',
        'description',
        'severity',
        'risk_score',
        'status',
        'resolved_at',
        'resolution_reason',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'risk_score' => 'integer',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }
}
