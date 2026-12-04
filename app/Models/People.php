<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class People extends Model
{
    use HasFactory, LogsActivity;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PROBATION = 'probation';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_RESIGNED = 'resigned';

    /**
     * @var list<string>
     */
    public const EMPLOYMENT_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_PROBATION,
        self::STATUS_SUSPENDED,
        self::STATUS_RESIGNED,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('People')
            ->logOnly([
                'fullname',
                'gender',
                'address',
                'city',
                'postal_code',
                'state',
                'country',
                'level_id',
                'department_id',
                'unit_id',
                'branch_id',
                'supervisor_id',
                'account_user_id',
                'employment_status',
                'joined_at',
                'user_id',
                'people_no',
                'created_at',
                'updated_at',
            ]);
    }

    protected $table = 'module_people';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'fullname',
        'gender',
        'address',
        'city',
        'postal_code',
        'state',
        'country',
        'level_id',
        'department_id',
        'unit_id',
        'branch_id',
        'supervisor_id',
        'account_user_id',
        'employment_status',
        'joined_at',
        'user_id',
        'people_no',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
        ];
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id')->withTrashed();
    }

    public function level()
    {
        return $this->hasOne(Levels::class, 'id', 'level_id');
    }

    public function department()
    {
        return $this->hasOne(Departments::class, 'id', 'department_id');
    }

    public function unit()
    {
        return $this->hasOne(Units::class, 'id', 'unit_id');
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class, 'people_no', 'people_no');
    }

    public function shiftAssignments(): MorphMany
    {
        return $this->morphMany(ShiftAssignment::class, 'assignable');
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class, 'people_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'people_id');
    }

    public function regularizations(): HasMany
    {
        return $this->hasMany(AttendanceRegularization::class, 'people_id');
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(PeopleCredential::class, 'people_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(People::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(People::class, 'supervisor_id');
    }

    public function accountUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_user_id')->withTrashed();
    }

    public function isActiveForClock(): bool
    {
        $status = $this->employment_status ?? self::STATUS_ACTIVE;

        return in_array($status, [self::STATUS_ACTIVE, self::STATUS_PROBATION], true);
    }
}
