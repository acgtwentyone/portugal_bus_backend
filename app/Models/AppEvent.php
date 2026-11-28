<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class AppEvent extends Model
{
    use Prunable;

    const UPDATED_AT = null;

    /** Eventos mais antigos do que isto são apagados (política de privacidade). */
    public const RETENTION_MONTHS = 12;

    protected $fillable = [
        'event_type',
        'device_id',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonths(self::RETENTION_MONTHS));
    }
}
