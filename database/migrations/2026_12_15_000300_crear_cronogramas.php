<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cronograma de desarrollo de sistemas (formato TECN-001-CRON):
 * un sistema con sus datos generales y sus etapas (análisis, diseño, desarrollo...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cronograma_sistema', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 200);
            $table->unsignedBigInteger('id_unidad')->nullable();   // unidad solicitante
            $table->date('fecha_inicio')->nullable();
            $table->text('descripcion')->nullable();
            $table->unsignedBigInteger('id_usuario')->nullable();  // quien lo registró
            $table->timestamps();

            $table->index('id_unidad');
        });

        Schema::create('cronograma_etapa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_cronograma')->constrained('cronograma_sistema')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->string('etapa', 100);
            $table->text('actividades')->nullable();
            $table->string('responsable', 150)->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->unsignedTinyInteger('avance')->default(0);     // 0 a 100
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cronograma_etapa');
        Schema::dropIfExists('cronograma_sistema');
    }
};
