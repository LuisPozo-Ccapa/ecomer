<?php

use App\Models\Plantilla;
use App\Models\Pregunta;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $plantillas = Plantilla::whereIn('slug', ['ecomer'])->get();

        foreach ($plantillas as $plantilla) {
            $seccion = $plantilla->secciones()->where('slug', 'nosotros')->first();
            if (! $seccion) {
                continue;
            }

            $preguntaValores = Pregunta::where('seccion_id', $seccion->id)
                ->whereNull('parent_id')
                ->where('label', 'Valores')
                ->first();

            $ordenAliados = $preguntaValores ? ($preguntaValores->orden + 1) : 5;

            $existeAliados = Pregunta::where('seccion_id', $seccion->id)
                ->whereNull('parent_id')
                ->where('label', 'Aliados')
                ->exists();

            if (! $existeAliados) {
                Pregunta::where('seccion_id', $seccion->id)
                    ->whereNull('parent_id')
                    ->where('orden', '>=', $ordenAliados)
                    ->increment('orden');
            }

            // 1. Pregunta principal 'Aliados'
            $preguntaAliados = Pregunta::updateOrCreate(
                [
                    'seccion_id' => $seccion->id,
                    'parent_id' => null,
                    'label' => 'Aliados',
                ],
                [
                    'tipo' => 'grupo',
                    'estructura' => 'objeto',
                    'orden' => $ordenAliados,
                    'requerida' => false,
                    'ayuda' => 'Logos de compañías aliadas mostrados en grilla estática (hasta 4) o carrusel automático (> 4).',
                ]
            );

            // 2. Hijos de Aliados: sub, Titulo, Descripcion, Logos
            Pregunta::updateOrCreate(
                [
                    'seccion_id' => $seccion->id,
                    'parent_id' => $preguntaAliados->id,
                    'label' => 'sub',
                ],
                [
                    'tipo' => 'texto',
                    'estructura' => 'objeto',
                    'orden' => 1,
                    'requerida' => false,
                    'ayuda' => 'Kicker superior en mayúsculas (Ej: RESPALDO Y CONFIANZA)',
                ]
            );

            Pregunta::updateOrCreate(
                [
                    'seccion_id' => $seccion->id,
                    'parent_id' => $preguntaAliados->id,
                    'label' => 'Titulo',
                ],
                [
                    'tipo' => 'texto',
                    'estructura' => 'objeto',
                    'orden' => 2,
                    'requerida' => false,
                    'ayuda' => 'Título principal (Ej: Compañías Aliadas)',
                ]
            );

            Pregunta::updateOrCreate(
                [
                    'seccion_id' => $seccion->id,
                    'parent_id' => $preguntaAliados->id,
                    'label' => 'Descripcion',
                ],
                [
                    'tipo' => 'area',
                    'estructura' => 'objeto',
                    'orden' => 3,
                    'requerida' => false,
                    'ayuda' => 'Subtítulo o texto introductorio opcional',
                ]
            );

            $logos = Pregunta::updateOrCreate(
                [
                    'seccion_id' => $seccion->id,
                    'parent_id' => $preguntaAliados->id,
                    'label' => 'Logos',
                ],
                [
                    'tipo' => 'grupo',
                    'estructura' => 'array',
                    'orden' => 4,
                    'requerida' => false,
                    'ayuda' => 'Lista de compañías aliadas (si hay más de 4 se activa el carrusel automáticamente)',
                ]
            );

            // 3. Sub-hijos de Logos: Logo, Nombre, Enlace
            Pregunta::updateOrCreate(
                [
                    'seccion_id' => $seccion->id,
                    'parent_id' => $logos->id,
                    'label' => 'Logo',
                ],
                [
                    'tipo' => 'imagen',
                    'estructura' => 'objeto',
                    'orden' => 1,
                    'requerida' => true,
                    'ayuda' => 'Logo de la compañía aliada',
                ]
            );

            Pregunta::updateOrCreate(
                [
                    'seccion_id' => $seccion->id,
                    'parent_id' => $logos->id,
                    'label' => 'Nombre',
                ],
                [
                    'tipo' => 'texto',
                    'estructura' => 'objeto',
                    'orden' => 2,
                    'requerida' => false,
                    'ayuda' => 'Nombre de la empresa aliada (texto alternativo)',
                ]
            );

            Pregunta::updateOrCreate(
                [
                    'seccion_id' => $seccion->id,
                    'parent_id' => $logos->id,
                    'label' => 'Enlace',
                ],
                [
                    'tipo' => 'enlace',
                    'estructura' => 'objeto',
                    'orden' => 3,
                    'requerida' => false,
                    'ayuda' => 'URL opcional del sitio web de la compañía aliada',
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $plantillas = Plantilla::whereIn('slug', ['ecomer'])->get();

        foreach ($plantillas as $plantilla) {
            $seccion = $plantilla->secciones()->where('slug', 'nosotros')->first();
            if ($seccion) {
                $pregunta = Pregunta::where('seccion_id', $seccion->id)
                    ->whereNull('parent_id')
                    ->where('label', 'Aliados')
                    ->first();

                if ($pregunta) {
                    $orden = $pregunta->orden;
                    $pregunta->delete();

                    Pregunta::where('seccion_id', $seccion->id)
                        ->whereNull('parent_id')
                        ->where('orden', '>', $orden)
                        ->decrement('orden');
                }
            }
        }
    }
};
