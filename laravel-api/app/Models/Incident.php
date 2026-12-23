<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    use HasFactory;

    protected $fillable = [
        'assigned_user_id',
        'title',
        'description',
        'severity',
        'status',
        'remediation_steps',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function alerts()
    {
        return $this->belongsToMany(Alert::class, 'incident_alert')->withTimestamps();
    }

    public function notes()
    {
        return $this->hasMany(IncidentNote::class)->latest();
    }

    public function timeline()
    {
        return $this->hasMany(IncidentTimelineEntry::class)->latest();
    }
}
