<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class DeviceToken extends Model
{
    use Prunable;

    /** Tokens sem uso há mais tempo do que isto são apagados (política de privacidade). */
    public const RETENTION_MONTHS = 6;

    protected $fillable = [
        'token',
    ];

    /**
     * "Sem uso" = sem novo registo (o registo é feito ao criar um alerta e atualiza updated_at).
     */
    public function prunable(): Builder
    {
        return static::where('updated_at', '<', now()->subMonths(self::RETENTION_MONTHS));
    }
}
