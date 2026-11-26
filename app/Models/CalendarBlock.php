<?php

/** Día completo bloqueado en el calendario. */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CalendarBlock extends Model
{
    use HasUuids;

    protected $table = 'calendar_blocks';

    public const UPDATED_AT = null;

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
        ];
    }
}
