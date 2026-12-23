<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SecurityEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'occurred_at',
        'source_identifier',
        'category',
        'source_ip',
        'description',
        'request_metadata',
        'severity',
        'processing_status',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'request_metadata' => 'array',
        ];
    }

    public function features()
    {
        return $this->hasOne(EventFeature::class);
    }

    public function detectionResults()
    {
        return $this->hasMany(DetectionResult::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }
}
