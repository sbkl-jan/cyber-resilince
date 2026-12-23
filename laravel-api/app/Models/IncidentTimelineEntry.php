<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncidentTimelineEntry extends Model
{
    protected $fillable = [
        'incident_id',
        'user_id',
        'action',
        'details',
        'changes',
    ];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }
}
