<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoteRequest;
use App\Models\News;
use App\Models\Vote;
use App\Services\NewsDomainService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoteController extends Controller
{
    public function vote($newsId, VoteRequest $request, NewsDomainService $domain)
    {
        $user = $request->user();
        $valor = (int) $request->validated()['valor'];

        $news = News::findOrFail($newsId);

        try {
            return DB::transaction(function () use ($news, $user, $valor, $domain) {
                // Inserta voto (UNIQUE news_id,user_id)
                Vote::create([
                    'news_id' => $news->id,
                    'user_id' => $user->id,
                    'valor'   => $valor,
                ]);

                // Recalcular contadores y estatus (consenso simple)
                $domain->recomputeCountersAndStatus($news->fresh());

                return response()->json([
                    'message' => 'Voto registrado',
                    'news'    => $news->fresh(['votes']),
                ]);
            });
        } catch (QueryException $e) {
            // Doble voto (clave única)
            if ((int) $e->errorInfo[1] === 1062) {
                return response()->json(['message'=>'Ya has votado esta noticia'], 409);
            }
            throw $e;
        }
    }
}
