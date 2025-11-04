<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NewsSource;
use App\Models\Vote;
use App\Services\NewsDomainService;
use App\Services\MLClientService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $q = News::query()->with('source:id,nombre');

        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }
        if ($sid = $request->query('source_id')) {
            $q->where('source_id', (int)$sid);
        }
        if ($search = $request->query('q')) {
            $q->where(function($qq) use ($search) {
                $qq->where('titulo','like',"%{$search}%")
                   ->orWhere('texto','like',"%{$search}%");
            });
        }

        $news = $q->orderByDesc('id')->paginate(10)->withQueryString();
        // Evitar duplicados por nombre en el listado de fuentes
        $sources = NewsSource::orderBy('nombre')->get(['id','nombre'])->unique('nombre')->values();

        return view('news.index', compact('news','sources'));
    }

    public function show($id)
    {
        $news = News::with(['source:id,nombre','votes' => function($q){ $q->latest(); }])->findOrFail($id);
        $userVoted = Auth::check()
            ? Vote::where('news_id',$news->id)->where('user_id',Auth::id())->exists()
            : false;

        return view('news.show', compact('news','userVoted'));
    }

    public function vote($id, Request $request, NewsDomainService $domain)
    {
        $request->validate(['valor' => ['required','integer','in:0,1']]);

        $news = News::findOrFail($id);
        $valor = (int) $request->input('valor');

        try {
            DB::transaction(function () use ($news, $valor, $domain) {
                Vote::create([
                    'news_id' => $news->id,
                    'user_id' => Auth::id(),
                    'valor'   => $valor,
                ]);
                $domain->recomputeCountersAndStatus($news->fresh());
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                return back()->withErrors(['vote'=>'Ya has votado esta noticia']);
            }
            throw $e;
        }

        return back()->with('ok','Voto registrado');
    }

    public function predict($id, MLClientService $ml)
    {
        $news = News::findOrFail($id);
        $resp = $ml->predict($news->titulo, $news->texto);

        if (($resp['label'] ?? null) === null) {
            return back()->withErrors(['predict'=>'Predicción no disponible (ML fuera de lÃ­nea o error).']);
        }

        DB::transaction(function () use ($news, $resp) {
            $news->etiqueta_ml   = $resp['label'];
            $news->confianza_ml  = $resp['confidence'];
            $news->model_version = $resp['model_version'];
            $news->save();
        });

        return back()->with('ok','Predicción actualizada');
    }
    public function hydrateBody($id, \App\Services\ArticleExtractor $extractor)
{
    $news = \App\Models\News::findOrFail($id);
    if (!$news->enlace) return back()->withErrors(['hydrate'=>'La noticia no tiene enlace.']);

    $full = $extractor->extract($news->enlace);
    if ($full && mb_strlen($full) > mb_strlen((string)$news->texto)) {
        $news->texto = $full;
        $news->save();
        return back()->with('ok','Cuerpo extrai­do y actualizado');
    }
    return back()->withErrors(['hydrate'=>'No se pudo mejorar el texto.']);
}

}
