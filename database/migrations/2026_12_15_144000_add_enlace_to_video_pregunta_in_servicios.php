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
            $seccion = $plantilla->secciones()->where('slug', 'servicios')->first();
            if (! $seccion) {
                continue;
            }

            $preguntaVideo = Pregunta::where('seccion_id', $seccion->id)
                ->whereNull('parent_id')
                ->where('label', 'Video')
                ->first();

            if (! $preguntaVideo) {
                continue;
            }

            Pregunta::updateOrCreate(
                [
                    'seccion_id' => $seccion->id,
                    'parent_id' => $preguntaVideo->id,
                    'label' => 'Enlace',
                ],
                [
                    'tipo' => 'enlace',
                    'estructura' => 'objeto',
                    'orden' => 3,
                    'requerida' => false,
                    'ayuda' => 'URL del video de YouTube (ej: https://www.youtube.com/watch?v=...)',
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
            $seccion = $plantilla->secciones()->where('slug', 'servicios')->first();
            if (! $seccion) {
                continue;
            }

            $preguntaVideo = Pregunta::where('seccion_id', $seccion->id)
                ->whereNull('parent_id')
                ->where('label', 'Video')
                ->first();

            if ($preguntaVideo) {
                Pregunta::where('seccion_id', $seccion->id)
                    ->where('parent_id', $preguntaVideo->id)
                    ->where('label', 'Enlace')
                    ->delete();
            }
        }
    }
};
