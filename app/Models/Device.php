<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Device extends Model
{
    use HasFactory, LogsActivity;

    public const TYPE_KIOSK = 'kiosk';

    public const TYPE_THUMBPRINT = 'thumbprint';

    public const TYPE_FACE = 'face';

    public const TYPE_NFC_READER = 'nfc_reader';

    public const TYPE_HYBRID = 'hybrid';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_KIOSK,
        self::TYPE_THUMBPRINT,
        self::TYPE_FACE,
        self::TYPE_NFC_READER,
        self::TYPE_HYBRID,
    ];

    protected $table = 'devices';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'device_uid',
        'type',
        'location',
        'allowed_methods',
        'api_token_hash',
        'hmac_secret',
        'is_active',
        'last_heartbeat_at',
        'ip_whitelist',
        'latitude',
        'longitude',
        'geofence_radius_meters',
        'user_id',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'api_token_hash',
        'hmac_secret',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Device')
            ->logOnly([
                'name',
                'device_uid',
                'type',
                'location',
                'allowed_methods',
                'is_active',
                'last_heartbeat_at',
                'ip_whitelist',
                'latitude',
                'longitude',
                'geofence_radius_meters',
                'user_id',
                'created_at',
                'updated_at',
            ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allowed_methods' => 'array',
            'ip_whitelist' => 'array',
            'hmac_secret' => 'encrypted',
            'is_active' => 'boolean',
            'last_heartbeat_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'geofence_radius_meters' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isOnline(int $thresholdMinutes = 5): bool
    {
        return $this->last_heartbeat_at !== null
            && $this->last_heartbeat_at->gte(now()->subMinutes($thresholdMinutes));
    }

    public function hasGeofence(): bool
    {
        return $this->latitude !== null
            && $this->longitude !== null
            && $this->geofence_radius_meters !== null
            && $this->geofence_radius_meters > 0;
    }
}
