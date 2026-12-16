<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CronogramaSistema extends Model
{
    protected $table = 'cronograma_sistema';

    protected $fillable = ['nombre', 'id_unidad', 'fecha_inicio', 'descripcion', 'id_usuario'];

    protected $casts = ['fecha_inicio' => 'date'];

    /** Etapas que trae un sistema nuevo, como en el formato TECN-001-CRON */
    public const ETAPAS_BASE = [
        ['ANÁLISIS', 'RECOLECCIÓN DE REQUERIMIENTOS.'],
        ['DISEÑO', 'MODELADO DE BASE DE DATOS, VISTAS.'],
        ['DESARROLLO', 'CODIFICACIÓN.'],
        ['PRUEBAS', 'PRUEBAS Y CORRECCIONES.'],
        ['IMPLEMENTACIÓN', 'DESPLIEGUE Y CAPACITACIÓN.'],
    ];

    public function etapas()
    {
        return $this->hasMany(CronogramaEtapa::class, 'id_cronograma')->orderBy('orden')->orderBy('id');
    }

    public function unidad()
    {
        return $this->belongsTo(Unidad::class, 'id_unidad');
    }
}
