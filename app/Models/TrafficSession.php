<?php

namespace App\Models;

use App\Enums\TrafficReferrerSource;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrafficSession extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'started_at',
        'last_activity_at',
        'referrer',
        'referrer_host',
        'source',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'device_type',
        'user_id',
        'landing_path',
        'exit_path',
        'hits_count',
        'total_duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    /**
     * @return Attribute<TrafficReferrerSource, TrafficReferrerSource|string>
     */
    protected function source(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value) => TrafficReferrerSource::tryFrom((string) $value)
                ?? TrafficReferrerSource::Direct,
            set: fn (TrafficReferrerSource|string $value) => $value instanceof TrafficReferrerSource
                ? $value->value
                : $value,
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hits(): HasMany
    {
        return $this->hasMany(TrafficSessionHit::class)->orderBy('viewed_at');
    }
}
