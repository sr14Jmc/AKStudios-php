<?php

/** Recordatorio atendido hasta una fecha. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReminderDismissal extends Model
{
    protected $table = 'reminder_dismissals';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sent' => 'boolean',
        ];
    }
}
