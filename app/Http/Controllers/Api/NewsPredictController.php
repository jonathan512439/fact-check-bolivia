<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Services\MLClientService;
use Illuminate\Support\Facades\DB;

/**
 * Solicita predicción ML para una noticia existente y persiste el resultado.
 */
class NewsPredictController extends Controller
{
    /**
     * Llama al ML con titulo+texto y guarda etiqueta_ml, confianza_ml, model_version.
     */
    public function predictForNews($id, MLClientService $ml)
    {
        $news = News::findOrFail($id);

        // Llama al ML
        $resp = $ml->predict($news->titulo, $news->texto);

        if (($resp['label'] ?? null) === null) {
            return response()->json(['message' => 'Predicción no disponible', 'data' => $resp], 503);
        }

        // Persistir resultados
        DB::transaction(function () use ($news, $resp) {
            $news->etiqueta_ml   = $resp['label'];
            $news->confianza_ml  = $resp['confidence'];
            $news->model_version = $resp['model_version'];
            $news->save();
        });

        // Devuelve noticia con campos ML actualizados + respuesta del ML
        return response()->json([
            'news' => $news->fresh(),
            'ml'   => $resp,
        ]);
    }
}


