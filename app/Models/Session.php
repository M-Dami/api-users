<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Session extends Model
{
    protected $table = 'user_sessions';
    
    public $fillable = [
        'user_id',
        'ip_address',
        'country',
        'city',
        'latitude',
        'longitude',
    ];

    /* Obtener el usuario y sus sesiones */
    /* UN USUARIO TENDRA MUCHAS SESsIONES */
    /* RELACION 1 A MUCHOS */
    /* BelongsTo: Pertenece a */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }
}
