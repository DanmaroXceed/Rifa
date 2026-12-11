<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ganador de una rifa anterior: no participa en el sorteo actual. */
class GanadorAnterior extends Model
{
    protected $table = 'ganadores_anteriores';

    protected $fillable = [
        'numero_emp',
        'nombre',
    ];
}
