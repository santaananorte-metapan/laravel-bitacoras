<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CronogramaEtapa extends Model
{
    protected $table = 'cronograma_etapa';

    protected $fillable = [
        'id_cronograma', 'orden', 'etapa', 'actividades', 'responsable',
        'fecha_inicio', 'fecha_fin', 'avance', 'observaciones',
    ];

    protected $casts = ['fecha_inicio' => 'date', 'fecha_fin' => 'date', 'avance' => 'integer'];
}
