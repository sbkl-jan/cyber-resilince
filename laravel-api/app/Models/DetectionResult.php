<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetectionResult extends Model
{
    protected $fillable = [
        'security_event_id',
        'model_version_id',
        'detection_source',
        'classification',
        'anomaly_score',
        'confidence',
        'explanation',
        'detected_at',
    ];

    protected function casts(): array
    {
        return [
            'anomaly_score' => 'float',
            'confidence' => 'float',
            'explanation' => 'array',
            'detected_at' => 'datetime',
        ];
    }
}
