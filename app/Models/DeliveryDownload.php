<?php

/** Una descarga de un archivo de entrega (R2): quién (cliente o equipo) y cuándo. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryDownload extends Model
{
    protected $table = 'delivery_downloads';

    public const UPDATED_AT = null;

    /** Todo se asigna desde DeliveryService. */
    protected $guarded = [];
}
