<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PeopleCredential extends Model
{
    use HasFactory, LogsActivity;

    public const TYPE_NFC_CARD = 'nfc_card';

    public const TYPE_APPLE_NFC = 'apple_nfc';

    public const TYPE_ANDROID_NFC = 'android_nfc';

    public const TYPE_THUMBPRINT = 'thumbprint';

    public const TYPE_FACE = 'face';

    public const TYPE_QR_CODE = 'qr_code';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_NFC_CARD,
        self::TYPE_APPLE_NFC,
        self::TYPE_ANDROID_NFC,
        self::TYPE_THUMBPRINT,
        self::TYPE_FACE,
        self::TYPE_QR_CODE,
    ];

    protected $table = 'people_credentials';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'people_id',
        'credential_type',
        'credential_uid',
        'label',
        'is_active',
        'revoked_at',
        'user_id',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('PeopleCredential')
            ->logOnly([
                'people_id',
                'credential_type',
                'credential_uid',
                'label',
                'is_active',
                'revoked_at',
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
            'is_active' => 'boolean',
            'revoked_at' => 'datetime',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(People::class, 'people_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereNull('revoked_at');
    }
}
