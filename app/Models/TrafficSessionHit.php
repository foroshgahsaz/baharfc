<?php

namespace App\Models;

use App\Enums\TrafficEntityType;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
        ];
    }

    /**
     * @return Attribute<?TrafficEntityType, ?TrafficEntityType|string>
     */
    protected function entityType(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value) {
                if ($value === null || $value === '') {
                    return null;
                }

                return TrafficEntityType::tryFrom((string) $value);
            },
            set: function (mixed $value) {
                if ($value === null || $value === '') {
                    return null;
                }

                return $value instanceof TrafficEntityType ? $value->value : $value;
            },
        );
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrafficSession::class, 'traffic_session_id');
    }
}
