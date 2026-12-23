<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventFeature extends Model
{
    protected $fillable = [
        'security_event_id',
        'feature_values',
        'feature_schema_version',
    ];

    protected function casts(): array
    {
        return ['feature_values' => 'array'];
    }

    public function securityEvent()
    {
        return $this->belongsTo(SecurityEvent::class);
    }
}
