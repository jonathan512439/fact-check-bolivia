<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNewsRequest;
use App\Models\News;
use App\Models\NewsSource;
use App\Services\NewsDomainService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $q = News::query()->with('source:id,nombre');

        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }
        if ($request->filled('source_id')) {
            $q->where('source_id', (int) $request->query('source_id'));
        }
        if ($search = $request->query('q')) {
            $q->where(function($qq) use ($search) {
                $qq->where('titulo','like',"%{$search}%")
                   ->orWhere('texto','like',"%{$search}%");
            });
        }

        return $q->orderByDesc('id')->paginate(10);
    }

    public function show($id)
    {
        $news = News::with(['source:id,nombre','votes:id,news_id,user_id,valor,created_at'])->findOrFail($id);
        return $news;
    }

    public function store(StoreNewsRequest $request, NewsDomainService $domain)
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id ?? null;

        // normaliza URL si viene → se guarda en 'enlace'
        if (!empty($data['enlace'])) {
            $data['enlace'] = $domain::normalizeUrl($data['enlace']);
        }

        // crea en transacción por si quieres acoplar alias/duplicados
        return DB::transaction(function () use ($data) {
            $n = News::create($data);
            return response()->json($n, 201);
        });
    }
    public function hydrateBody($id, \App\Services\ArticleExtractor $extractor)
    {
     $news = \App\Models\News::findOrFail($id);
     if (!$news->enlace) return back()->withErrors(['hydrate'=>'La noticia no tiene enlace.']);

     $full = $extractor->extract($news->enlace);
        if ($full && mb_strlen($full) > mb_strlen((string)$news->texto)) {
        $news->texto = $full;
        $news->save();
        return back()->with('ok','Cuerpo extraído y actualizado');
        }
        return back()->withErrors(['hydrate'=>'No se pudo mejorar el texto.']);
    }

}
