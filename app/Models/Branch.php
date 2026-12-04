<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Branch extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'branches';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'address',
        'timezone',
        'latitude',
        'longitude',
        'geofence_radius_meters',
        'is_active',
        'user_id',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Branch')
            ->logOnly([
                'name',
                'code',
                'address',
                'timezone',
                'latitude',
                'longitude',
                'geofence_radius_meters',
                'is_active',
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
            'latitude' => 'float',
            'longitude' => 'float',
            'geofence_radius_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function people(): HasMany
    {
        return $this->hasMany(People::class, 'branch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function hasGeofence(): bool
    {
        return $this->latitude !== null
            && $this->longitude !== null
            && ($this->geofence_radius_meters ?? 0) > 0;
    }
}
