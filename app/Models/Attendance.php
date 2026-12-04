<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Attendance extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Attendance')
            ->logOnly([
                'people_no',
                'shift_id',
                'scheduled_in',
                'scheduled_out',
                'clock_in',
                'clock_out',
                'status',
                'late_minutes',
                'early_leave_minutes',
                'worked_minutes',
                'overtime_minutes',
                'is_holiday',
                'clock_method',
                'device_id',
                'idempotency_key',
                'latitude',
                'longitude',
                'metadata',
                'created_at',
                'updated_at',
            ]);
    }

    protected $table = 'module_attendances';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'people_no',
        'shift_id',
        'scheduled_in',
        'scheduled_out',
        'clock_in',
        'clock_out',
        'status',
        'late_minutes',
        'early_leave_minutes',
        'worked_minutes',
        'overtime_minutes',
        'is_holiday',
        'clock_method',
        'device_id',
        'idempotency_key',
        'latitude',
        'longitude',
        'metadata',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_in' => 'datetime',
            'scheduled_out' => 'datetime',
            'clock_in' => 'datetime',
            'clock_out' => 'datetime',
            'late_minutes' => 'integer',
            'early_leave_minutes' => 'integer',
            'worked_minutes' => 'integer',
            'overtime_minutes' => 'integer',
            'is_holiday' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'metadata' => 'array',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(People::class, 'people_no', 'people_no');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id', 'device_uid');
    }
}
