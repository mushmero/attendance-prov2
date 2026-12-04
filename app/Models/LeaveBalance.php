<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LeaveBalance extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('LeaveBalance')
            ->logOnly([
                'people_id',
                'leave_type_id',
                'year',
                'entitled_days',
                'used_days',
                'user_id',
            ]);
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'people_id',
        'leave_type_id',
        'year',
        'entitled_days',
        'used_days',
        'user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'entitled_days' => 'float',
            'used_days' => 'float',
        ];
    }

    public function remainingDays(): float
    {
        return max(0.0, round((float) $this->entitled_days - (float) $this->used_days, 2));
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(People::class, 'people_id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
