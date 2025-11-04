<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MLClientService;
use Illuminate\Http\Request;

/**
 * Predicción directa contra el servicio de ML usando title/body proporcionados.
 */
class PredictController extends Controller
{
    /**
     * Valida la entrada y retorna {label, confidence, model_version} o 503 si no hay respuesta.
     */
    public function predict(Request $request, MLClientService $ml)
    {
        $data = $request->validate([
            'title' => ['required','string','min:3'],
            'body'  => ['required','string','min:10'],
        ]);

        $resp = $ml->predict($data['title'], $data['body']);

        if ($resp['label'] === null) {
            // Fallback cuando el ML no responde o error
            return response()->json([
                'message' => 'Predicción no disponible',
                'data'    => $resp
            ], 503);
        }

        return response()->json($resp, 200);
    }
}
