<?php

namespace App\Models;

use App\Enums\TrafficEntityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrafficSessionHit extends Model
{
    protected $fillable = [
        'traffic_session_id',
        'viewed_at',
        'path',
        'entity_type',
        'entity_key',
        'duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
            'entity_type' => TrafficEntityType::class,
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrafficSession::class, 'traffic_session_id');
    }
}
