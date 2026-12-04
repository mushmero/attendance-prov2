<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AppSetting extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('AppSetting')
            ->logOnly([
                'parameter',
                'value',
                'user_id',
                'created_at',
                'updated_at',
            ]);
    }

    protected $table = 'module_appsetting';

    protected static function booted(): void
    {
        $clearCompanyCache = static function (self $setting): void {
            if ($setting->parameter === 'company_name') {
                Cache::forget('app:company_name');
            }
        };

        static::saved($clearCompanyCache);
        static::deleted($clearCompanyCache);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'parameter',
        'value',
        'user_id',
    ];

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id')->withTrashed();
    }
}
